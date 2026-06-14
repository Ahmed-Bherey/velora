<?php

namespace App\Listeners;

use App\Events\ReservationCancelled;
use App\Notifications\ReservationCancelledNotification;
use Illuminate\Contracts\Queue\ShouldQueue;

class SendReservationCancelledNotification implements ShouldQueue
{
    public string $queue = 'notifications';

    public function handle(ReservationCancelled $event): void
    {
        $reservation = $event->reservation;
        $reservation->customer?->notify(new ReservationCancelledNotification($reservation));
    }
}
