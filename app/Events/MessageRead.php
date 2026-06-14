<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Broadcast when a recipient reads a message (delivers read receipts).
 * Service wiring: dispatch from ChatService::markRead() once Chat is implemented.
 */
class MessageRead implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly int    $chatId,
        public readonly int    $readerId,
        public readonly string $messageId,
        public readonly string $readAt,
    ) {}

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel("chat.{$this->chatId}"),
        ];
    }

    public function broadcastAs(): string
    {
        return 'message.read';
    }

    public function broadcastWith(): array
    {
        return [
            'chat_id'    => $this->chatId,
            'message_id' => $this->messageId,
            'reader_id'  => $this->readerId,
            'read_at'    => $this->readAt,
        ];
    }
}
