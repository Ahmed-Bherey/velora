<?php

namespace App\Console\Commands;

use App\Services\ReservationService;
use Illuminate\Console\Command;

class MarkNoShowReservationsCommand extends Command
{
    protected $signature   = 'reservations:mark-no-show';
    protected $description = 'Auto-mark confirmed reservations as no-show when their time slot has passed.';

    public function __construct(private readonly ReservationService $reservationService)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $count = $this->reservationService->autoMarkNoShows();

        $this->info("Marked {$count} reservation(s) as no-show.");

        return self::SUCCESS;
    }
}
