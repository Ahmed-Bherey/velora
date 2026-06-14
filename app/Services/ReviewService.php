<?php

namespace App\Services;

use App\Models\Restaurant;
use App\Models\Review;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

class ReviewService
{
    public function list(Restaurant $restaurant, int $perPage = 15): LengthAwarePaginator
    {
        return $restaurant->reviews()
            ->with('customer:id,name')
            ->latest()
            ->paginate($perPage);
    }

    public function create(User $customer, Restaurant $restaurant, array $data): Review
    {
        // One review per customer per restaurant
        $existing = Review::where('customer_id', $customer->id)
            ->where('restaurant_id', $restaurant->id)
            ->exists();

        if ($existing) {
            throw ValidationException::withMessages([
                'restaurant_id' => ['You have already reviewed this restaurant.'],
            ]);
        }

        $review = Review::create([
            'customer_id'    => $customer->id,
            'restaurant_id'  => $restaurant->id,
            'reservation_id' => $data['reservation_id'] ?? null,
            'rating'         => $data['rating'],
            'comment'        => $data['comment'] ?? null,
        ]);

        // Recalculate restaurant rating
        $restaurant->recalculateRating();

        return $review->load('customer:id,name');
    }

    public function update(Review $review, array $data): Review
    {
        $review->update(array_filter([
            'rating'  => $data['rating']  ?? null,
            'comment' => $data['comment'] ?? null,
        ]));

        // Recalculate
        $review->restaurant->recalculateRating();

        return $review->fresh()->load('customer:id,name');
    }

    public function delete(Review $review): void
    {
        $restaurant = $review->restaurant;
        $review->delete();
        $restaurant->recalculateRating();
    }
}
