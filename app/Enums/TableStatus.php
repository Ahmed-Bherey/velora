<?php

namespace App\Enums;

enum TableStatus: string
{
    case AVAILABLE    = 'available';
    case UNAVAILABLE  = 'unavailable';
    case MAINTENANCE  = 'maintenance';
    case RESERVED     = 'reserved';

    public function label(): string
    {
        return match($this) {
            self::AVAILABLE   => 'Available',
            self::UNAVAILABLE => 'Unavailable',
            self::MAINTENANCE => 'Under Maintenance',
            self::RESERVED    => 'Reserved',
        };
    }

    public function isBookable(): bool
    {
        return $this === self::AVAILABLE;
    }
}
