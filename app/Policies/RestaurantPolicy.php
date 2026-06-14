<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Restaurant;
use App\Models\User;

class RestaurantPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(?User $user, Restaurant $restaurant): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->hasRole([UserRole::SUPER_ADMIN->value, UserRole::RESTAURANT_OWNER->value]);
    }

    public function update(User $user, Restaurant $restaurant): bool
    {
        if ($user->hasRole(UserRole::SUPER_ADMIN->value)) {
            return true;
        }

        if ($user->hasRole(UserRole::RESTAURANT_OWNER->value)) {
            return $restaurant->owner_id === $user->id;
        }

        if ($user->hasRole(UserRole::RESTAURANT_MANAGER->value)) {
            return $restaurant->branches()
                ->whereHas('managers', fn ($q) => $q->where('user_id', $user->id))
                ->exists();
        }

        return false;
    }

    public function delete(User $user, Restaurant $restaurant): bool
    {
        if ($user->hasRole(UserRole::SUPER_ADMIN->value)) {
            return true;
        }

        return $user->hasRole(UserRole::RESTAURANT_OWNER->value)
            && $restaurant->owner_id === $user->id;
    }

    public function manageReservations(User $user, Restaurant $restaurant): bool
    {
        if ($user->hasRole(UserRole::SUPER_ADMIN->value)) {
            return true;
        }

        if ($user->hasRole(UserRole::RESTAURANT_OWNER->value) && $restaurant->owner_id === $user->id) {
            return true;
        }

        // Manager assigned to a branch of this restaurant
        if ($user->hasRole(UserRole::RESTAURANT_MANAGER->value)) {
            return $restaurant->branches()
                ->whereHas('managers', fn ($q) => $q->where('user_id', $user->id))
                ->exists();
        }

        return false;
    }
}
