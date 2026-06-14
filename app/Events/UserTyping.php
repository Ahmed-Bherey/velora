<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Broadcast when a user starts/stops typing in a chat.
 * This event is NOT queued — it must be dispatched synchronously for UX responsiveness.
 * Remove ShouldBroadcast and implement ShouldBroadcastNow for instant delivery.
 */
class UserTyping implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly int    $chatId,
        public readonly int    $userId,
        public readonly bool   $isTyping,
    ) {}

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel("chat.{$this->chatId}"),
        ];
    }

    public function broadcastAs(): string
    {
        return 'user.typing';
    }

    public function broadcastWith(): array
    {
        return [
            'chat_id'   => $this->chatId,
            'user_id'   => $this->userId,
            'is_typing' => $this->isTyping,
        ];
    }
}
