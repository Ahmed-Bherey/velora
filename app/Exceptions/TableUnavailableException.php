<?php

namespace App\Exceptions;

use Exception;

class TableUnavailableException extends Exception
{
    public function __construct(string $message = 'The requested table is not available.')
    {
        parent::__construct($message, 422);
    }
}
