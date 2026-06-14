<?php

namespace App\Listeners;

use App\Events\ReservationConfirmed;
use App\Notifications\ReservationConfirmedNotification;
use Illuminate\Contracts\Queue\ShouldQueue;

class SendReservationConfirmedNotification implements ShouldQueue
{
    public string $queue = 'notifications';

    public function handle(ReservationConfirmed $event): void
    {
        $reservation = $event->reservation;
        $reservation->customer?->notify(new ReservationConfirmedNotification($reservation));
    }
}
