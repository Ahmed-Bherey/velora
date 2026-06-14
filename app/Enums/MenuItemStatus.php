<?php

namespace App\Enums;

enum MenuItemStatus: string
{
    case AVAILABLE   = 'available';
    case UNAVAILABLE = 'unavailable';
    case OUT_OF_STOCK = 'out_of_stock';

    public function label(): string
    {
        return match($this) {
            self::AVAILABLE    => 'Available',
            self::UNAVAILABLE  => 'Unavailable',
            self::OUT_OF_STOCK => 'Out of Stock',
        };
    }
}
