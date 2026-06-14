<?php

namespace App\Services;

use App\Models\Reservation;
use App\Models\RestaurantBranch;
use App\Models\User;
use App\Models\WaitingList;
use App\Models\WaitingListEntry;
use App\Events\WaitingListPromoted;
use App\Notifications\WaitingListPromotedNotification;
use Illuminate\Support\Facades\DB;

class WaitingListService
{
    /**
     * Get or create a waiting list for a branch/date.
     */
    public function getOrCreate(int $branchId, string $date, ?int $hallId = null): WaitingList
    {
        return WaitingList::firstOrCreate(
            ['branch_id' => $branchId, 'date' => $date],
            ['hall_id' => $hallId, 'is_active' => true]
        );
    }

    /**
     * Join the waiting list.
     */
    public function join(User $customer, int $branchId, string $date, int $partySize, ?string $notes = null): WaitingListEntry
    {
        $list = $this->getOrCreate($branchId, $date);

        // Check not already in list
        $existing = WaitingListEntry::where('waiting_list_id', $list->id)
            ->where('customer_id', $customer->id)
            ->whereIn('status', ['waiting', 'notified'])
            ->first();

        if ($existing) {
            throw new \InvalidArgumentException('You are already on the waiting list for this date.');
        }

        $position = $list->activeEntries()->max('position') + 1;

        return WaitingListEntry::create([
            'waiting_list_id'         => $list->id,
            'customer_id'             => $customer->id,
            'position'                => $position,
            'party_size'              => $partySize,
            'estimated_wait_minutes'  => $position * 20, // simple estimate
            'status'                  => 'waiting',
            'notes'                   => $notes,
        ]);
    }

    /**
     * Cancel a waiting list entry.
     */
    public function cancel(WaitingListEntry $entry): WaitingListEntry
    {
        $entry->update(['status' => 'cancelled']);
        $this->reorderPositions($entry->waiting_list_id);
        return $entry->fresh();
    }

    /**
     * Promote the next person when a table becomes available.
     */
    public function promoteNext(int $waitingListId, int $partySize): ?WaitingListEntry
    {
        $next = WaitingListEntry::where('waiting_list_id', $waitingListId)
            ->where('status', 'waiting')
            ->where('party_size', '<=', $partySize)
            ->orderBy('position')
            ->first();

        if (!$next) return null;

        $next->update([
            'status'       => 'notified',
            'notified_at'  => now(),
        ]);

        $next->load('waitingList.branch');
        $next->customer?->notify(new WaitingListPromotedNotification($next));
        event(new WaitingListPromoted($next));

        return $next;
    }

    /**
     * Mark as seated (after reservation is created for them).
     */
    public function seat(WaitingListEntry $entry, Reservation $reservation): WaitingListEntry
    {
        $entry->update([
            'status'         => 'seated',
            'reservation_id' => $reservation->id,
            'seated_at'      => now(),
        ]);

        $this->reorderPositions($entry->waiting_list_id);

        return $entry->fresh();
    }

    public function getQueueStatus(int $branchId, string $date): array
    {
        $list = WaitingList::where('branch_id', $branchId)->where('date', $date)->first();

        if (!$list) return ['count' => 0, 'estimated_wait_minutes' => 0, 'entries' => []];

        $entries = $list->activeEntries()->with('customer:id,name,phone')->get();

        return [
            'count'                  => $entries->count(),
            'estimated_wait_minutes' => $entries->count() * 20,
            'entries'                => $entries,
        ];
    }

    private function reorderPositions(int $waitingListId): void
    {
        DB::transaction(function () use ($waitingListId) {
            $entries = WaitingListEntry::where('waiting_list_id', $waitingListId)
                ->where('status', 'waiting')
                ->orderBy('position')
                ->get();

            foreach ($entries as $i => $entry) {
                $entry->update([
                    'position'               => $i + 1,
                    'estimated_wait_minutes' => ($i + 1) * 20,
                ]);
            }
        });
    }
}
