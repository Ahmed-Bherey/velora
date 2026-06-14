<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Review;
use App\Models\User;

class ReviewPolicy
{
    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::CUSTOMER->value);
    }

    public function update(User $user, Review $review): bool
    {
        return $review->customer_id === $user->id;
    }

    public function delete(User $user, Review $review): bool
    {
        if ($user->hasRole(UserRole::SUPER_ADMIN->value)) {
            return true;
        }

        return $review->customer_id === $user->id;
    }
}
