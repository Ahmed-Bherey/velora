<?php

namespace App\Enums;

enum OrderStatus: string
{
    case PENDING    = 'pending';
    case ACCEPTED   = 'accepted';
    case PREPARING  = 'preparing';
    case READY      = 'ready';
    case SERVED     = 'served';
    case COMPLETED  = 'completed';
    case CANCELLED  = 'cancelled';

    public function label(): string
    {
        return match($this) {
            self::PENDING   => 'Pending',
            self::ACCEPTED  => 'Accepted',
            self::PREPARING => 'Preparing',
            self::READY     => 'Ready',
            self::SERVED    => 'Served',
            self::COMPLETED => 'Completed',
            self::CANCELLED => 'Cancelled',
        };
    }

    public function isActive(): bool
    {
        return in_array($this, [self::PENDING, self::ACCEPTED, self::PREPARING, self::READY, self::SERVED]);
    }

    public function canTransitionTo(self $next): bool
    {
        return match($this) {
            self::PENDING   => in_array($next, [self::ACCEPTED, self::CANCELLED]),
            self::ACCEPTED  => in_array($next, [self::PREPARING, self::CANCELLED]),
            self::PREPARING => in_array($next, [self::READY, self::CANCELLED]),
            self::READY     => in_array($next, [self::SERVED, self::COMPLETED]),
            self::SERVED    => $next === self::COMPLETED,
            default         => false,
        };
    }
}
