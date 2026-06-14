<?php

namespace App\Console\Commands;

use App\Interfaces\Repositories\ReservationRepositoryInterface;
use App\Notifications\ReservationReminderNotification;
use Illuminate\Console\Command;

class SendReservationRemindersCommand extends Command
{
    protected $signature   = 'reservations:reminders {--minutes=60 : How many minutes ahead to look}';
    protected $description = 'Send reminders for upcoming reservations.';

    public function __construct(private readonly ReservationRepositoryInterface $reservationRepository)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $minutes      = (int) $this->option('minutes');
        $reservations = $this->reservationRepository->getUpcomingReservations($minutes);

        $sent = 0;
        foreach ($reservations as $reservation) {
            $customer = $reservation->customer;
            if ($customer) {
                $customer->notify(new ReservationReminderNotification($reservation));
                $sent++;
            }
        }

        $this->info("Sent {$sent} reminder(s) for reservations in the next {$minutes} minutes.");

        return self::SUCCESS;
    }
}
