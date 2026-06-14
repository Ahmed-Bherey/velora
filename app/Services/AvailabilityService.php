<?php

namespace App\Services;

use App\Enums\ReservationStatus;
use App\Enums\TableStatus;
use App\Models\Hall;
use App\Models\Reservation;
use App\Models\RestaurantBranch;
use App\Models\Table;
use Illuminate\Support\Collection;

class AvailabilityService
{
    /**
     * Get all available tables for a branch/date/time/capacity combination.
     */
    public function getAvailableTables(
        int $branchId,
        string $date,
        string $startTime,
        string $endTime,
        int $capacity,
        ?int $hallId = null
    ): Collection {
        $query = Table::query()
            ->with(['hall'])
            ->whereHas('hall', function ($q) use ($branchId, $hallId) {
                $q->where('branch_id', $branchId)->where('is_active', true);
                if ($hallId) {
                    $q->where('id', $hallId);
                }
            })
            ->where('status', TableStatus::AVAILABLE)
            ->where('capacity', '>=', $capacity)
            ->whereDoesntHave('reservations', function ($q) use ($date, $startTime, $endTime) {
                $q->where('reservation_date', $date)
                  ->whereIn('status', ReservationStatus::blockingStatuses())
                  ->where('start_time', '<', $endTime)
                  ->where('end_time', '>', $startTime);
            });

        return $query->orderBy('capacity')->get();
    }

    /**
     * Check if a specific table is available for the given slot.
     */
    public function isTableAvailable(
        int $tableId,
        string $date,
        string $startTime,
        string $endTime,
        ?int $excludeReservationId = null
    ): bool {
        $table = Table::find($tableId);

        if (!$table || !$table->isAvailable()) {
            return false;
        }

        $query = Reservation::where('table_id', $tableId)
            ->where('reservation_date', $date)
            ->whereIn('status', ReservationStatus::blockingStatuses())
            ->where('start_time', '<', $endTime)
            ->where('end_time', '>', $startTime);

        if ($excludeReservationId) {
            $query->where('id', '!=', $excludeReservationId);
        }

        return $query->doesntExist();
    }

    /**
     * Find alternative tables when the requested table is not available.
     */
    public function getAlternativeTables(
        int $branchId,
        string $date,
        string $startTime,
        string $endTime,
        int $capacity,
        int $excludeTableId
    ): Collection {
        return $this->getAvailableTables($branchId, $date, $startTime, $endTime, $capacity)
            ->where('id', '!=', $excludeTableId)
            ->take(5);
    }

    /**
     * Get available time slots for a given branch/date/capacity.
     * Returns slots in 30-minute increments within working hours.
     */
    public function getAvailableTimeSlots(
        int $branchId,
        string $date,
        int $capacity,
        int $durationMinutes = 90
    ): array {
        $branch = RestaurantBranch::with('halls.tables')->find($branchId);

        if (!$branch) {
            return [];
        }

        // Determine working hours for the date
        $dayOfWeek   = strtolower(date('l', strtotime($date)));
        $workingHours = $branch->working_hours[$dayOfWeek] ?? ['open' => '09:00', 'close' => '22:00'];

        if (empty($workingHours) || ($workingHours['closed'] ?? false)) {
            return [];
        }

        $openTime  = $workingHours['open']  ?? '09:00';
        $closeTime = $workingHours['close'] ?? '22:00';

        $slots    = [];
        $current  = strtotime("{$date} {$openTime}");
        $close    = strtotime("{$date} {$closeTime}");
        $duration = $durationMinutes * 60;

        while (($current + $duration) <= $close) {
            $startTime = date('H:i', $current);
            $endTime   = date('H:i', $current + $duration);

            $available = $this->getAvailableTables($branchId, $date, $startTime, $endTime, $capacity);

            if ($available->isNotEmpty()) {
                $slots[] = [
                    'start_time'      => $startTime,
                    'end_time'        => $endTime,
                    'available_count' => $available->count(),
                ];
            }

            $current += 1800; // 30-minute increments
        }

        return $slots;
    }

    /**
     * Find alternative time slots when the requested slot has no availability.
     */
    public function getAlternativeTimeSlots(
        int $branchId,
        string $date,
        string $preferredStartTime,
        int $capacity,
        int $durationMinutes = 90,
        int $windowHours = 2
    ): array {
        $allSlots    = $this->getAvailableTimeSlots($branchId, $date, $capacity, $durationMinutes);
        $preferred   = strtotime("{$date} {$preferredStartTime}");
        $windowSecs  = $windowHours * 3600;

        return array_filter($allSlots, function ($slot) use ($date, $preferred, $windowSecs) {
            $slotTime = strtotime("{$date} {$slot['start_time']}");
            return abs($slotTime - $preferred) <= $windowSecs;
        });
    }
}
