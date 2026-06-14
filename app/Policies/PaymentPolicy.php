<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Payment;
use App\Models\User;

class PaymentPolicy
{
    public function initiate(User $user, Payment $payment): bool
    {
        return $payment->customer_id === $user->id;
    }

    public function refund(User $user, Payment $payment): bool
    {
        if ($user->hasRole(UserRole::SUPER_ADMIN->value)) {
            return true;
        }

        // Only restaurant owners/managers of the restaurant that owns the order may refund.
        // Customers cannot self-refund — refunds are initiated by staff only.
        if ($user->hasRole([UserRole::RESTAURANT_OWNER->value, UserRole::RESTAURANT_MANAGER->value])) {
            $restaurantId = $payment->order?->restaurant_id
                ?? $payment->reservation?->restaurant_id;

            if ($restaurantId === null) {
                return false;
            }

            return $user->restaurants()->where('id', $restaurantId)->exists();
        }

        return false;
    }
}
