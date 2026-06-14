<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\GroupReservation;
use App\Models\User;

class GroupReservationPolicy
{
    public function view(User $user, GroupReservation $booking): bool
    {
        if ($user->hasRole(UserRole::SUPER_ADMIN->value)) {
            return true;
        }

        if ($booking->customer_id === $user->id) {
            return true;
        }

        return $this->userManagesRestaurant($user, $booking->restaurant_id);
    }

    public function create(User $user): bool
    {
        return true; // any authenticated user may create a group booking
    }

    public function confirm(User $user, GroupReservation $booking): bool
    {
        if ($user->hasRole(UserRole::SUPER_ADMIN->value)) {
            return true;
        }

        return $this->userManagesRestaurant($user, $booking->restaurant_id);
    }

    public function cancel(User $user, GroupReservation $booking): bool
    {
        if ($user->hasRole(UserRole::SUPER_ADMIN->value)) {
            return true;
        }

        if ($booking->customer_id === $user->id) {
            return true;
        }

        return $this->userManagesRestaurant($user, $booking->restaurant_id);
    }

    private function userManagesRestaurant(User $user, int $restaurantId): bool
    {
        if ($user->hasRole(UserRole::RESTAURANT_OWNER->value)) {
            return $user->restaurants()->where('id', $restaurantId)->exists();
        }

        if ($user->hasRole(UserRole::RESTAURANT_MANAGER->value)) {
            $restaurant = \App\Models\Restaurant::find($restaurantId);
            if (!$restaurant) {
                return false;
            }
            return $restaurant->branches()
                ->whereHas('managers', fn ($q) => $q->where('user_id', $user->id))
                ->exists();
        }

        return false;
    }
}
