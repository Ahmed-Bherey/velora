<?php

namespace App\Services;

use App\Interfaces\Repositories\RestaurantRepositoryInterface;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Storage;

class RestaurantService
{
    public function __construct(
        private readonly RestaurantRepositoryInterface $restaurantRepository,
    ) {}

    public function list(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->restaurantRepository->paginate($filters, $perPage);
    }

    public function findBySlug(string $slug): ?Restaurant
    {
        return $this->restaurantRepository->findBySlug($slug);
    }

    public function create(User $owner, array $data): Restaurant
    {
        $data['owner_id'] = $owner->id;
        $data             = $this->handleFileUploads($data);

        return $this->restaurantRepository->create($data);
    }

    public function update(Restaurant $restaurant, array $data): Restaurant
    {
        $data = $this->handleFileUploads($data, $restaurant);

        return $this->restaurantRepository->update($restaurant, $data);
    }

    public function delete(Restaurant $restaurant): bool
    {
        // Clean up files
        if ($restaurant->logo) {
            Storage::disk('public')->delete($restaurant->logo);
        }
        if ($restaurant->cover_image) {
            Storage::disk('public')->delete($restaurant->cover_image);
        }

        return $this->restaurantRepository->delete($restaurant);
    }

    public function search(string $term, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->restaurantRepository->search($term, $filters, $perPage);
    }

    private function handleFileUploads(array $data, ?Restaurant $existing = null): array
    {
        if (!empty($data['logo']) && $data['logo'] instanceof UploadedFile) {
            if ($existing?->logo) {
                Storage::disk('public')->delete($existing->logo);
            }
            $data['logo'] = $data['logo']->store('restaurants/logos', 'public');
        }

        if (!empty($data['cover_image']) && $data['cover_image'] instanceof UploadedFile) {
            if ($existing?->cover_image) {
                Storage::disk('public')->delete($existing->cover_image);
            }
            $data['cover_image'] = $data['cover_image']->store('restaurants/covers', 'public');
        }

        return $data;
    }
}
