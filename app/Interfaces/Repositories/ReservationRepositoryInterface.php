<?php

namespace App\Interfaces\Repositories;

use App\Models\Reservation;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface ReservationRepositoryInterface
{
    public function findById(int $id): ?Reservation;

    public function create(array $data): Reservation;

    public function update(Reservation $reservation, array $data): Reservation;

    public function getCustomerReservations(int $customerId, array $filters = [], int $perPage = 15): LengthAwarePaginator;

    public function getRestaurantReservations(int $restaurantId, array $filters = [], int $perPage = 15): LengthAwarePaginator;

    public function getConflictingReservations(int $tableId, string $date, string $startTime, string $endTime, ?int $excludeId = null): Collection;

    public function getUpcomingReservations(int $minutesAhead = 60): Collection;

    public function getPendingExpiredReservations(): Collection;

    public function getConfirmedNoShowCandidates(): Collection;

    public function getDashboardStats(array $filters = []): array;
}
