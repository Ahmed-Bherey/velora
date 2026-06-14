<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Broadcast when a chat message is sent.
 * Service wiring: dispatch from ChatService::send() once the Chat feature is implemented.
 */
class MessageSent implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly int    $chatId,
        public readonly int    $senderId,
        public readonly int    $recipientId,
        public readonly string $messageId,
        public readonly string $content,
        public readonly string $sentAt,
    ) {}

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel("chat.{$this->chatId}"),
        ];
    }

    public function broadcastAs(): string
    {
        return 'message.sent';
    }

    public function broadcastWith(): array
    {
        return [
            'chat_id'      => $this->chatId,
            'message_id'   => $this->messageId,
            'sender_id'    => $this->senderId,
            'content'      => $this->content,
            'sent_at'      => $this->sentAt,
        ];
    }
}
