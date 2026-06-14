<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    public function view(User $user, Order $order): bool
    {
        if ($user->hasRole(UserRole::SUPER_ADMIN->value)) return true;
        if ($order->customer_id === $user->id) return true;
        return $user->hasRole([UserRole::RESTAURANT_OWNER->value, UserRole::RESTAURANT_MANAGER->value])
            && $user->restaurants()->where('id', $order->restaurant_id)->exists();
    }

    public function cancel(User $user, Order $order): bool
    {
        if ($user->hasRole(UserRole::SUPER_ADMIN->value)) {
            return true;
        }

        if ($order->customer_id === $user->id) {
            return $order->status->isActive();
        }

        // Restaurant owner/manager may cancel any active order at their restaurant
        if ($user->hasRole([UserRole::RESTAURANT_OWNER->value, UserRole::RESTAURANT_MANAGER->value])) {
            return $order->status->isActive()
                && $user->restaurants()->where('id', $order->restaurant_id)->exists();
        }

        return false;
    }
}
