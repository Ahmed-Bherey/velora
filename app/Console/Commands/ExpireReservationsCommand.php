<?php

namespace App\Console\Commands;

use App\Services\ReservationService;
use Illuminate\Console\Command;

class ExpireReservationsCommand extends Command
{
    protected $signature   = 'reservations:expire';
    protected $description = 'Mark past pending reservations as expired.';

    public function __construct(private readonly ReservationService $reservationService)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $count = $this->reservationService->expirePendingReservations();

        $this->info("Expired {$count} reservation(s).");

        return self::SUCCESS;
    }
}
