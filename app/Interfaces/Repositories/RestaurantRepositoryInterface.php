<?php

namespace App\Interfaces\Repositories;

use App\Models\Restaurant;
use Illuminate\Pagination\LengthAwarePaginator;

interface RestaurantRepositoryInterface
{
    public function paginate(array $filters = [], int $perPage = 15): LengthAwarePaginator;

    public function findById(int $id): ?Restaurant;

    public function findBySlug(string $slug): ?Restaurant;

    public function create(array $data): Restaurant;

    public function update(Restaurant $restaurant, array $data): Restaurant;

    public function delete(Restaurant $restaurant): bool;

    public function search(string $term, array $filters = [], int $perPage = 15): LengthAwarePaginator;
}
