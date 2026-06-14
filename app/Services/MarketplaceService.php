<?php

namespace App\Services;

use App\Models\FeaturedListing;
use App\Models\Restaurant;
use Illuminate\Pagination\LengthAwarePaginator;

class MarketplaceService
{
    public function featured(int $perPage = 10): LengthAwarePaginator
    {
        return Restaurant::whereHas('featuredListings', fn ($q) =>
                $q->where('type', 'featured')
                  ->where('is_active', true)
                  ->where('starts_at', '<=', now())
                  ->where('ends_at', '>=', now())
            )
            ->with(['branches'])
            ->withCount('reviews')
            ->where('status', 'active')
            ->paginate($perPage);
    }

    public function sponsored(int $perPage = 5): LengthAwarePaginator
    {
        return Restaurant::whereHas('featuredListings', fn ($q) =>
                $q->where('type', 'sponsored')
                  ->where('is_active', true)
                  ->where('starts_at', '<=', now())
                  ->where('ends_at', '>=', now())
            )
            ->where('status', 'active')
            ->paginate($perPage);
    }

    public function nearby(float $lat, float $lng, int $radiusKm = 5, int $perPage = 15): LengthAwarePaginator
    {
        $restaurants = Restaurant::where('status', 'active')
            ->with(['branches' => fn ($q) => $q->where('is_active', true)->whereNotNull('latitude')->whereNotNull('longitude')])
            ->get();

        $nearbyIds = $restaurants->filter(function ($restaurant) use ($lat, $lng, $radiusKm) {
            return $restaurant->branches->contains(function ($branch) use ($lat, $lng, $radiusKm) {
                return $this->haversineKm($lat, $lng, (float) $branch->latitude, (float) $branch->longitude) <= $radiusKm;
            });
        })->pluck('id');

        $page    = LengthAwarePaginator::resolveCurrentPage();
        $items   = Restaurant::whereIn('id', $nearbyIds)
            ->where('status', 'active')
            ->with(['branches'])
            ->get();
        $slice   = $items->slice(($page - 1) * $perPage, $perPage)->values();

        return new LengthAwarePaginator($slice, $items->count(), $perPage, $page, [
            'path' => LengthAwarePaginator::resolveCurrentPath(),
        ]);
    }

    private function haversineKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadius = 6371;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
        return $earthRadius * 2 * asin(sqrt($a));
    }

    public function addFeaturedListing(Restaurant $restaurant, array $data): FeaturedListing
    {
        return FeaturedListing::create([
            'restaurant_id' => $restaurant->id,
            'type'          => $data['type'],
            'priority'      => $data['priority'] ?? 0,
            'daily_budget'  => $data['daily_budget'] ?? null,
            'starts_at'     => $data['starts_at'],
            'ends_at'       => $data['ends_at'],
            'is_active'     => true,
        ]);
    }
}
