<?php

namespace App\Repositories;

use App\Enums\ReservationStatus;
use App\Interfaces\Repositories\ReservationRepositoryInterface;
use App\Models\Reservation;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ReservationRepository implements ReservationRepositoryInterface
{
    public function findById(int $id): ?Reservation
    {
        return Reservation::with(['customer:id,name,email,phone', 'restaurant:id,name', 'branch:id,name,address', 'hall:id,name', 'table:id,name,capacity', 'guests'])->find($id);
    }

    public function create(array $data): Reservation
    {
        return Reservation::create($data);
    }

    public function update(Reservation $reservation, array $data): Reservation
    {
        $reservation->update($data);
        return $reservation->fresh();
    }

    public function getCustomerReservations(int $customerId, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Reservation::with(['restaurant:id,name,logo', 'branch:id,name', 'table:id,name,capacity'])
            ->where('customer_id', $customerId);

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['from_date'])) {
            $query->where('reservation_date', '>=', $filters['from_date']);
        }

        if (!empty($filters['to_date'])) {
            $query->where('reservation_date', '<=', $filters['to_date']);
        }

        return $query->orderBy('reservation_date', 'desc')
                     ->orderBy('start_time', 'desc')
                     ->paginate($perPage);
    }

    public function getRestaurantReservations(int $restaurantId, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Reservation::with(['customer:id,name,email,phone', 'branch:id,name', 'hall:id,name', 'table:id,name'])
            ->where('restaurant_id', $restaurantId);

        if (!empty($filters['branch_id'])) {
            $query->where('branch_id', $filters['branch_id']);
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['date'])) {
            $query->where('reservation_date', $filters['date']);
        }

        if (!empty($filters['from_date'])) {
            $query->where('reservation_date', '>=', $filters['from_date']);
        }

        if (!empty($filters['to_date'])) {
            $query->where('reservation_date', '<=', $filters['to_date']);
        }

        return $query->orderBy('reservation_date', 'desc')
                     ->orderBy('start_time', 'asc')
                     ->paginate($perPage);
    }

    /**
     * Find reservations that overlap with the given time slot on the same table.
     * Uses DB-level check for the availability engine.
     */
    public function getConflictingReservations(int $tableId, string $date, string $startTime, string $endTime, ?int $excludeId = null): Collection
    {
        $query = Reservation::where('table_id', $tableId)
            ->where('reservation_date', $date)
            ->whereIn('status', ReservationStatus::blockingStatuses())
            ->where(function ($q) use ($startTime, $endTime) {
                // Overlap: existing.start < new.end AND existing.end > new.start
                $q->where(function ($inner) use ($startTime, $endTime) {
                    $inner->where('start_time', '<', $endTime)
                          ->where('end_time', '>', $startTime);
                });
            });

        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }

        return $query->get();
    }

    public function getUpcomingReservations(int $minutesAhead = 60): Collection
    {
        $now   = now();
        $until = now()->addMinutes($minutesAhead);

        return Reservation::with(['customer', 'restaurant', 'branch'])
            ->where('status', ReservationStatus::CONFIRMED)
            ->where('reservation_date', $now->toDateString())
            ->whereTime('start_time', '>=', $now->format('H:i:s'))
            ->whereTime('start_time', '<=', $until->format('H:i:s'))
            ->get();
    }

    public function getPendingExpiredReservations(): Collection
    {
        // Reservations that are pending for too long (e.g. past their date/time)
        return Reservation::where('status', ReservationStatus::PENDING)
            ->where(function ($q) {
                $q->where('reservation_date', '<', today())
                  ->orWhere(function ($inner) {
                      $inner->where('reservation_date', today())
                            ->whereTime('end_time', '<', now()->format('H:i:s'));
                  });
            })
            ->get();
    }

    public function getConfirmedNoShowCandidates(): Collection
    {
        // CONFIRMED reservations whose end time has passed without a check-in.
        return Reservation::where('status', ReservationStatus::CONFIRMED)
            ->where(function ($q) {
                $q->where('reservation_date', '<', today())
                  ->orWhere(function ($inner) {
                      $inner->where('reservation_date', today())
                            ->whereTime('end_time', '<', now()->format('H:i:s'));
                  });
            })
            ->get();
    }

    public function getDashboardStats(array $filters = []): array
    {
        return [
            'total_reservations'    => Reservation::count(),
            'reservations_today'    => Reservation::whereDate('reservation_date', today())->count(),
            'pending'               => Reservation::where('status', ReservationStatus::PENDING)->count(),
            'confirmed'             => Reservation::where('status', ReservationStatus::CONFIRMED)->count(),
            'cancelled'             => Reservation::where('status', ReservationStatus::CANCELLED)->count(),
            'completed'             => Reservation::where('status', ReservationStatus::COMPLETED)->count(),
            'most_reserved'         => Reservation::select('restaurant_id', DB::raw('count(*) as total'))
                                                  ->with('restaurant:id,name')
                                                  ->groupBy('restaurant_id')
                                                  ->orderByDesc('total')
                                                  ->limit(5)
                                                  ->get(),
        ];
    }
}
