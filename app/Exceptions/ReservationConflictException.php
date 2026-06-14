<?php

namespace App\Exceptions;

use Exception;

class ReservationConflictException extends Exception
{
    public function __construct(string $message = 'Reservation conflict: this time slot is already booked.')
    {
        parent::__construct($message, 409);
    }
}
