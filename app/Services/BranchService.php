<?php

namespace App\Services;

use App\Models\Restaurant;
use App\Models\RestaurantBranch;
use Illuminate\Database\Eloquent\Collection;

class BranchService
{
    public function list(Restaurant $restaurant): Collection
    {
        return $restaurant->branches()->withCount('halls')->get();
    }

    public function create(Restaurant $restaurant, array $data): RestaurantBranch
    {
        return $restaurant->branches()->create($data);
    }

    public function update(RestaurantBranch $branch, array $data): RestaurantBranch
    {
        $branch->update($data);
        return $branch->fresh();
    }

    public function delete(RestaurantBranch $branch): bool
    {
        $hasActive = $branch->reservations()
            ->whereIn('status', ['pending', 'confirmed', 'checked_in'])
            ->exists();

        if ($hasActive) {
            throw new \InvalidArgumentException(
                'Cannot delete branch "' . $branch->name . '" — it has active reservations.'
            );
        }

        return $branch->delete();
    }
}
