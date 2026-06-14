<?php

namespace App\Events;

use App\Models\Reservation;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ReservationCreated implements ShouldBroadcast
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
        return 'reservation.created';
    }

    public function broadcastWith(): array
    {
        return [
            'reservation_id'    => $this->reservation->id,
            'confirmation_code' => $this->reservation->confirmation_code,
            'status'            => $this->reservation->status->value,
            'table'             => $this->reservation->table?->name,
            'date'              => $this->reservation->reservation_date->format('Y-m-d'),
            'start_time'        => $this->reservation->start_time,
        ];
    }
}
