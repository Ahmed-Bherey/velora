<?php

namespace App\Listeners;

use App\Events\ReservationCreated;
use App\Notifications\ReservationCreatedNotification;
use Illuminate\Contracts\Queue\ShouldQueue;

class SendReservationCreatedNotification implements ShouldQueue
{
    public string $queue = 'notifications';

    public function handle(ReservationCreated $event): void
    {
        $reservation = $event->reservation;
        $customer    = $reservation->customer;

        if ($customer) {
            $customer->notify(new ReservationCreatedNotification($reservation));
        }
    }
}
