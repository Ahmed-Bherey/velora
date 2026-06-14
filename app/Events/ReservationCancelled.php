<?php

namespace App\Events;

use App\Models\Reservation;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ReservationCancelled implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public readonly Reservation $reservation) {}

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel("user.{$this->reservation->customer_id}"),
            new PrivateChannel("restaurant.{$this->reservation->restaurant_id}"),
        ];
    }

    public function broadcastAs(): string
    {
        return 'reservation.cancelled';
    }

    public function broadcastWith(): array
    {
        return [
            'reservation_id' => $this->reservation->id,
            'status'         => $this->reservation->status->value,
            'reason'         => $this->reservation->cancellation_reason,
        ];
    }
}
