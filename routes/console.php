<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| Scheduled Tasks
|--------------------------------------------------------------------------
*/

Schedule::command('reservations:expire')->everyFifteenMinutes()
         ->withoutOverlapping()
         ->runInBackground();

Schedule::command('reservations:reminders --minutes=60')->everyThirtyMinutes()
         ->withoutOverlapping()
         ->runInBackground();

Schedule::command('reservations:mark-no-show')->everyFifteenMinutes()
         ->withoutOverlapping()
         ->runInBackground();
