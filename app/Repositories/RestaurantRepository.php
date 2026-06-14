<?php

namespace App\Repositories;

use App\Enums\RestaurantStatus;
use App\Interfaces\Repositories\RestaurantRepositoryInterface;
use App\Models\Restaurant;
use App\Traits\Filterable;
use Illuminate\Pagination\LengthAwarePaginator;

class RestaurantRepository implements RestaurantRepositoryInterface
{
    use Filterable;

    public function paginate(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Restaurant::with(['owner:id,name', 'branches'])
            ->withCount(['branches', 'reviews']);

        // Apply filters
        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        } else {
            $query->where('status', RestaurantStatus::ACTIVE);
        }

        if (!empty($filters['search'])) {
            $this->applySearch($query, $filters['search'], ['name', 'description']);
        }

        if (!empty($filters['rating_min'])) {
            $query->where('average_rating', '>=', $filters['rating_min']);
        }

        if (!empty($filters['city'])) {
            $query->whereHas('branches', function ($q) use ($filters) {
                $q->where('address', 'LIKE', "%{$filters['city']}%");
            });
        }

        // Date/time/capacity availability filter
        if (!empty($filters['date']) && !empty($filters['time']) && !empty($filters['capacity'])) {
            $query->whereHas('branches.halls.tables', function ($q) use ($filters) {
                $q->where('capacity', '>=', $filters['capacity'])
                  ->where('status', 'available')
                  ->whereDoesntHave('reservations', function ($rq) use ($filters) {
                      $rq->whereIn('status', ['pending', 'confirmed', 'checked_in'])
                         ->where('reservation_date', $filters['date'])
                         ->where(function ($tq) use ($filters) {
                             $tq->whereBetween('start_time', [$filters['time'], $filters['time']])
                                ->orWhere(function ($iq) use ($filters) {
                                    $iq->where('start_time', '<=', $filters['time'])
                                       ->where('end_time', '>', $filters['time']);
                                });
                         });
                  });
            });
        }

        $this->applySorting($query, $filters['sort_by'] ?? null, $filters['sort_dir'] ?? null, ['name', 'average_rating', 'created_at']);

        return $query->paginate($perPage);
    }

    public function findById(int $id): ?Restaurant
    {
        return Restaurant::with(['owner:id,name', 'branches', 'reviews'])->find($id);
    }

    public function findBySlug(string $slug): ?Restaurant
    {
        return Restaurant::with(['owner:id,name', 'branches'])->where('slug', $slug)->first();
    }

    public function create(array $data): Restaurant
    {
        return Restaurant::create($data);
    }

    public function update(Restaurant $restaurant, array $data): Restaurant
    {
        $restaurant->update($data);
        return $restaurant->fresh();
    }

    public function delete(Restaurant $restaurant): bool
    {
        return $restaurant->delete();
    }

    public function search(string $term, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $filters['search'] = $term;
        return $this->paginate($filters, $perPage);
    }
}
