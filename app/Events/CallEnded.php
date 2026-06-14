<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Broadcast when a call ends (any party). Used for CallAccepted/CallRejected
 * flows — broadcast CallEnded with a reason field instead of separate events
 * to simplify client-side state machines.
 */
class CallEnded implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly string  $callId,
        public readonly int     $callerId,
        public readonly int     $recipientId,
        public readonly string  $reason,     // 'accepted' | 'rejected' | 'missed' | 'ended'
        public readonly ?int    $durationSeconds = null,
        public readonly ?string $endedAt = null,
    ) {}

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel("user.{$this->callerId}"),
            new PrivateChannel("user.{$this->recipientId}"),
        ];
    }

    public function broadcastAs(): string
    {
        return 'call.ended';
    }

    public function broadcastWith(): array
    {
        return [
            'call_id'          => $this->callId,
            'reason'           => $this->reason,
            'duration_seconds' => $this->durationSeconds,
            'ended_at'         => $this->endedAt ?? now()->toIso8601String(),
        ];
    }
}
