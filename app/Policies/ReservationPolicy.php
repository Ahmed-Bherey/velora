<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Reservation;
use App\Models\User;

class ReservationPolicy
{
    public function view(User $user, Reservation $reservation): bool
    {
        if ($user->hasRole(UserRole::SUPER_ADMIN->value)) {
            return true;
        }

        // Customer can view their own
        if ($reservation->customer_id === $user->id) {
            return true;
        }

        // Owner/manager can view reservations at their restaurant
        if ($user->hasRole([UserRole::RESTAURANT_OWNER->value, UserRole::RESTAURANT_MANAGER->value])) {
            return $this->userManagesRestaurant($user, $reservation->restaurant_id);
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::CUSTOMER->value)
            || $user->hasRole(UserRole::SUPER_ADMIN->value);
    }

    public function update(User $user, Reservation $reservation): bool
    {
        return $reservation->customer_id === $user->id
            && $reservation->canBeCancelled();
    }

    public function cancel(User $user, Reservation $reservation): bool
    {
        if ($user->hasRole(UserRole::SUPER_ADMIN->value)) {
            return true;
        }

        // Customer can cancel their own
        if ($reservation->customer_id === $user->id) {
            return $reservation->canBeCancelled();
        }

        // Staff can cancel for their restaurant
        if ($user->hasRole([UserRole::RESTAURANT_OWNER->value, UserRole::RESTAURANT_MANAGER->value])) {
            return $this->userManagesRestaurant($user, $reservation->restaurant_id)
                && $reservation->canBeCancelled();
        }

        return false;
    }

    public function confirm(User $user, Reservation $reservation): bool
    {
        if ($user->hasRole(UserRole::SUPER_ADMIN->value)) {
            return true;
        }

        return $user->hasRole([UserRole::RESTAURANT_OWNER->value, UserRole::RESTAURANT_MANAGER->value])
            && $this->userManagesRestaurant($user, $reservation->restaurant_id);
    }

    public function checkIn(User $user, Reservation $reservation): bool
    {
        return $this->confirm($user, $reservation);
    }

    public function noShow(User $user, Reservation $reservation): bool
    {
        if ($user->hasRole(UserRole::SUPER_ADMIN->value)) {
            return true;
        }

        return $user->hasRole([UserRole::RESTAURANT_OWNER->value, UserRole::RESTAURANT_MANAGER->value])
            && $this->userManagesRestaurant($user, $reservation->restaurant_id);
    }

    public function viewRestaurantReservations(User $user, int $restaurantId): bool
    {
        if ($user->hasRole(UserRole::SUPER_ADMIN->value)) {
            return true;
        }

        return $user->hasRole([UserRole::RESTAURANT_OWNER->value, UserRole::RESTAURANT_MANAGER->value])
            && $this->userManagesRestaurant($user, $restaurantId);
    }

    private function userManagesRestaurant(User $user, int $restaurantId): bool
    {
        if ($user->hasRole(UserRole::RESTAURANT_OWNER->value)) {
            return $user->restaurants()->where('id', $restaurantId)->exists();
        }

        if ($user->hasRole(UserRole::RESTAURANT_MANAGER->value)) {
            return \App\Models\Restaurant::where('id', $restaurantId)
                ->whereHas('branches.managers', fn ($q) => $q->where('user_id', $user->id))
                ->exists();
        }

        return false;
    }
}
