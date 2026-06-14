<?php

namespace App\Providers;

use App\Events\ReservationCancelled;
use App\Events\ReservationConfirmed;
use App\Events\ReservationCreated;
use App\Listeners\SendReservationCancelledNotification;
use App\Listeners\SendReservationConfirmedNotification;
use App\Listeners\SendReservationCreatedNotification;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    protected $listen = [
        Registered::class => [
            SendEmailVerificationNotification::class,
        ],

        ReservationCreated::class => [
            SendReservationCreatedNotification::class,
        ],

        ReservationConfirmed::class => [
            SendReservationConfirmedNotification::class,
        ],

        ReservationCancelled::class => [
            SendReservationCancelledNotification::class,
        ],
    ];

    public function boot(): void {}

    public function shouldDiscoverEvents(): bool
    {
        return false;
    }
}
