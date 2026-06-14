<?php

namespace App\Enums;

enum ReservationStatus: string
{
    case PENDING    = 'pending';
    case CONFIRMED  = 'confirmed';
    case CHECKED_IN = 'checked_in';
    case COMPLETED  = 'completed';
    case CANCELLED  = 'cancelled';
    case EXPIRED    = 'expired';
    case NO_SHOW    = 'no_show';

    public function label(): string
    {
        return match($this) {
            self::PENDING    => 'Pending',
            self::CONFIRMED  => 'Confirmed',
            self::CHECKED_IN => 'Checked In',
            self::COMPLETED  => 'Completed',
            self::CANCELLED  => 'Cancelled',
            self::EXPIRED    => 'Expired',
            self::NO_SHOW    => 'No Show',
        };
    }

    public function isActive(): bool
    {
        return in_array($this, [self::PENDING, self::CONFIRMED, self::CHECKED_IN]);
    }

    public function canBeCancelled(): bool
    {
        return in_array($this, [self::PENDING, self::CONFIRMED]);
    }

    public function canBeConfirmed(): bool
    {
        return $this === self::PENDING;
    }

    public function canCheckIn(): bool
    {
        return $this === self::CONFIRMED;
    }

    /**
     * Statuses that block a table slot (prevent double booking)
     */
    public static function blockingStatuses(): array
    {
        return [
            self::PENDING->value,
            self::CONFIRMED->value,
            self::CHECKED_IN->value,
        ];
    }
}
