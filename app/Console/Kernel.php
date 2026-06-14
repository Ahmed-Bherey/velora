<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    protected function schedule(Schedule $schedule): void
    {
        // Expire stale pending reservations every 15 minutes
        $schedule->command('reservations:expire')->everyFifteenMinutes();

        // Send reminders for reservations starting in ~60 minutes, every 30 minutes
        $schedule->command('reservations:reminders --minutes=60')->everyThirtyMinutes();

        // Auto-mark confirmed reservations as no-show after their slot passes, every 15 minutes
        $schedule->command('reservations:mark-no-show')->everyFifteenMinutes();
    }

    protected function commands(): void
    {
        $this->load(__DIR__ . '/Commands');

        require base_path('routes/console.php');
    }
}
