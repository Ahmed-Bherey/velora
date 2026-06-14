<?php

namespace App\Events;

use App\Models\WaitingListEntry;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class WaitingListPromoted implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public readonly WaitingListEntry $entry) {}

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel("user.{$this->entry->customer_id}"),
        ];
    }

    public function broadcastAs(): string
    {
        return 'waiting_list.promoted';
    }

    public function broadcastWith(): array
    {
        return [
            'entry_id'   => $this->entry->id,
            'party_size' => $this->entry->party_size,
            'branch_id'  => $this->entry->waitingList?->branch_id,
            'date'       => $this->entry->waitingList?->date?->format('Y-m-d'),
            'notified_at'=> $this->entry->notified_at?->toIso8601String(),
        ];
    }
}
