<?php namespace App\Enums;
enum SubscriptionStatus: string {
    case ACTIVE    = 'active';
    case TRIALING  = 'trialing';
    case EXPIRED   = 'expired';
    case CANCELLED = 'cancelled';
    case PAST_DUE  = 'past_due';
}
