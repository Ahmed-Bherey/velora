<?php

namespace App\Enums;

enum PlanTier: string
{
    case BASIC        = 'basic';
    case PROFESSIONAL = 'professional';
    case ENTERPRISE   = 'enterprise';

    public function maxBranches(): int
    {
        return match($this) {
            self::BASIC        => 1,
            self::PROFESSIONAL => 5,
            self::ENTERPRISE   => PHP_INT_MAX,
        };
    }

    public function maxTables(): int
    {
        return match($this) {
            self::BASIC        => 20,
            self::PROFESSIONAL => 100,
            self::ENTERPRISE   => PHP_INT_MAX,
        };
    }
}
