<?php

namespace App\Services;

use App\Models\Hall;
use App\Models\RestaurantBranch;
use Illuminate\Database\Eloquent\Collection;

class HallService
{
    public function list(RestaurantBranch $branch): Collection
    {
        return $branch->halls()->withCount('tables')->get();
    }

    public function create(RestaurantBranch $branch, array $data): Hall
    {
        return $branch->halls()->create($data);
    }

    public function update(Hall $hall, array $data): Hall
    {
        $hall->update($data);
        return $hall->fresh();
    }

    public function delete(Hall $hall): bool
    {
        $hasActive = $hall->tables()
            ->whereHas('reservations', fn ($q) =>
                $q->whereIn('status', ['pending', 'confirmed', 'checked_in'])
            )->exists();

        if ($hasActive) {
            throw new \InvalidArgumentException(
                'Cannot delete hall "' . $hall->name . '" — it has tables with active reservations.'
            );
        }

        return $hall->delete();
    }
}
