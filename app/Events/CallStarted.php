<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Broadcast when a call is initiated. The recipient listens on their private
 * user channel and renders an incoming-call UI.
 * Service wiring: dispatch from CallService::initiate() once Calls are implemented.
 */
class CallStarted implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly string $callId,
        public readonly int    $callerId,
        public readonly int    $recipientId,
        public readonly string $callType, // 'audio' | 'video'
        public readonly string $startedAt,
    ) {}

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel("user.{$this->recipientId}"),
        ];
    }

    public function broadcastAs(): string
    {
        return 'call.started';
    }

    public function broadcastWith(): array
    {
        return [
            'call_id'      => $this->callId,
            'caller_id'    => $this->callerId,
            'call_type'    => $this->callType,
            'started_at'   => $this->startedAt,
        ];
    }
}
