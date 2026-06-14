<?php

namespace App\Enums;

enum MembershipTier: string
{
    case BRONZE   = 'bronze';
    case SILVER   = 'silver';
    case GOLD     = 'gold';
    case PLATINUM = 'platinum';

    public function pointsMultiplier(): float
    {
        return match($this) {
            self::BRONZE   => 1.0,
            self::SILVER   => 1.5,
            self::GOLD     => 2.0,
            self::PLATINUM => 3.0,
        };
    }

    public function minPoints(): int
    {
        return match($this) {
            self::BRONZE   => 0,
            self::SILVER   => 500,
            self::GOLD     => 2000,
            self::PLATINUM => 5000,
        };
    }

    public static function forPoints(int $points): self
    {
        return match(true) {
            $points >= 5000 => self::PLATINUM,
            $points >= 2000 => self::GOLD,
            $points >= 500  => self::SILVER,
            default         => self::BRONZE,
        };
    }
}
