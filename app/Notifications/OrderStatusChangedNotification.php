<?php

namespace App\Notifications;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class OrderStatusChangedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly Order       $order,
        public readonly OrderStatus $newStatus,
    ) {
        $this->onQueue('notifications');
    }

    public function via(object $notifiable): array
    {
        return ['database', 'firebase'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'type'         => 'order_status_changed',
            'order_id'     => $this->order->id,
            'order_number' => $this->order->order_number,
            'new_status'   => $this->newStatus->value,
            'message'      => 'Your order is now: ' . $this->newStatus->label(),
        ];
    }

    public function toFirebase(object $notifiable): array
    {
        return [
            'title' => 'Order Update',
            'body'  => 'Your order #' . $this->order->order_number . ' is now: ' . $this->newStatus->label(),
            'type'  => 'order_status_changed',
            'data'  => [
                'order_id'   => (string) $this->order->id,
                'new_status' => $this->newStatus->value,
            ],
        ];
    }
}
