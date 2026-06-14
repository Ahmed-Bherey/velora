<?php

namespace App\Services;

use App\DTOs\Reservation\CreateReservationDTO;
use App\Enums\ReservationStatus;
use App\Enums\TableStatus;
use App\Events\ReservationCancelled;
use App\Events\ReservationConfirmed;
use App\Events\ReservationCreated;
use App\Events\ReservationNoShow;
use App\Events\ReservationUpdated;
use App\Events\TableStatusChanged;
use App\Exceptions\ReservationConflictException;
use App\Exceptions\TableUnavailableException;
use App\Interfaces\Repositories\ReservationRepositoryInterface;
use App\Models\Reservation;
use App\Models\Table;
use Illuminate\Support\Facades\DB;

class ReservationService
{
    public function __construct(
        private readonly ReservationRepositoryInterface $reservationRepository,
        private readonly AvailabilityService $availabilityService,
    ) {}

    /**
     * Create a reservation with full double-booking protection.
     * Uses DB transaction + row-level locking (SELECT FOR UPDATE).
     */
    public function create(CreateReservationDTO $dto): Reservation
    {
        return DB::transaction(function () use ($dto) {
            // Lock the table row to prevent concurrent bookings
            $table = Table::lockForUpdate()->findOrFail($dto->tableId);

            // Validate table is in bookable status
            if (!$table->isAvailable()) {
                throw new TableUnavailableException("Table {$table->name} is currently {$table->status->label()}.");
            }

            // Validate table capacity
            if ($table->capacity < $dto->guestCount) {
                throw new TableUnavailableException("Table {$table->name} can only accommodate {$table->capacity} guests.");
            }

            // Application-level conflict check (within the lock)
            $conflicts = $this->reservationRepository->getConflictingReservations(
                $dto->tableId,
                $dto->reservationDate,
                $dto->startTime,
                $dto->endTime
            );

            if ($conflicts->isNotEmpty()) {
                throw new ReservationConflictException(
                    "Table {$table->name} is already reserved for that time slot."
                );
            }

            // Create the reservation
            $reservation = $this->reservationRepository->create([
                'customer_id'      => $dto->customerId,
                'restaurant_id'    => $dto->restaurantId,
                'branch_id'        => $dto->branchId,
                'hall_id'          => $dto->hallId,
                'table_id'         => $dto->tableId,
                'reservation_date' => $dto->reservationDate,
                'start_time'       => $dto->startTime,
                'end_time'         => $dto->endTime,
                'guest_count'      => $dto->guestCount,
                'special_requests' => $dto->specialRequests,
                'status'           => ReservationStatus::PENDING,
            ]);

            // Add guests if provided
            if (!empty($dto->guests)) {
                foreach ($dto->guests as $guest) {
                    $reservation->guests()->create($guest);
                }
            }

            event(new ReservationCreated($reservation));

            return $reservation->load(['customer', 'restaurant', 'branch', 'hall', 'table', 'guests']);
        });
    }

    /**
     * Update a reservation's date/time/table/guest count with re-validation.
     * Only pending or confirmed reservations may be updated.
     */
    public function update(Reservation $reservation, array $data): Reservation
    {
        if (!in_array($reservation->status, [ReservationStatus::PENDING, ReservationStatus::CONFIRMED])) {
            throw new \InvalidArgumentException(
                "Only pending or confirmed reservations may be updated. Current status: {$reservation->status->label()}."
            );
        }

        $tableId         = $data['table_id']         ?? $reservation->table_id;
        $reservationDate = $data['reservation_date'] ?? $reservation->reservation_date->format('Y-m-d');
        $startTime       = $data['start_time']       ?? $reservation->start_time;
        $endTime         = $data['end_time']         ?? $reservation->end_time;
        $guestCount      = $data['guest_count']      ?? $reservation->guest_count;

        return DB::transaction(function () use ($reservation, $data, $tableId, $reservationDate, $startTime, $endTime, $guestCount) {
            $table = Table::lockForUpdate()->findOrFail($tableId);

            if ($table->capacity < $guestCount) {
                throw new TableUnavailableException("Table {$table->name} can only accommodate {$table->capacity} guests.");
            }

            $conflicts = $this->reservationRepository->getConflictingReservations(
                $tableId,
                $reservationDate,
                $startTime,
                $endTime,
                $reservation->id
            );

            if ($conflicts->isNotEmpty()) {
                throw new ReservationConflictException(
                    "Table {$table->name} is already reserved for that time slot."
                );
            }

            $this->reservationRepository->update($reservation, array_filter([
                'table_id'         => $data['table_id']         ?? null,
                'reservation_date' => $data['reservation_date'] ?? null,
                'start_time'       => $data['start_time']       ?? null,
                'end_time'         => $data['end_time']         ?? null,
                'guest_count'      => $data['guest_count']      ?? null,
                'special_requests' => array_key_exists('special_requests', $data) ? $data['special_requests'] : null,
            ], fn ($v) => $v !== null));

            $fresh = $reservation->fresh()->load(['customer', 'restaurant', 'branch', 'hall', 'table', 'guests']);
            event(new ReservationUpdated($fresh));

            return $fresh;
        });
    }

    /**
     * Confirm a reservation (by staff).
     */
    public function confirm(Reservation $reservation): Reservation
    {
        if (!$reservation->canBeConfirmed()) {
            throw new \InvalidArgumentException("Reservation cannot be confirmed in its current status: {$reservation->status->label()}.");
        }

        $this->reservationRepository->update($reservation, [
            'status' => ReservationStatus::CONFIRMED,
        ]);

        event(new ReservationConfirmed($reservation->fresh()));

        return $reservation->fresh();
    }

    /**
     * Cancel a reservation.
     */
    public function cancel(Reservation $reservation, ?string $reason = null): Reservation
    {
        if (!$reservation->canBeCancelled()) {
            throw new \InvalidArgumentException("Reservation cannot be cancelled in its current status: {$reservation->status->label()}.");
        }

        $this->reservationRepository->update($reservation, [
            'status'              => ReservationStatus::CANCELLED,
            'cancelled_at'        => now(),
            'cancellation_reason' => $reason,
        ]);

        event(new ReservationCancelled($reservation->fresh()));

        return $reservation->fresh();
    }

    /**
     * Check in a reservation.
     */
    public function checkIn(Reservation $reservation): Reservation
    {
        if (!$reservation->canCheckIn()) {
            throw new \InvalidArgumentException("Reservation cannot be checked in from status: {$reservation->status->label()}.");
        }

        $this->reservationRepository->update($reservation, [
            'status' => ReservationStatus::CHECKED_IN,
        ]);

        // Mark table as reserved
        $table = $reservation->table;
        $table->update(['status' => TableStatus::RESERVED]);
        event(new TableStatusChanged($table, TableStatus::RESERVED));

        return $reservation->fresh();
    }

    /**
     * Complete a reservation.
     */
    public function complete(Reservation $reservation): Reservation
    {
        $this->reservationRepository->update($reservation, [
            'status' => ReservationStatus::COMPLETED,
        ]);

        // Release the table back to available
        $table = $reservation->table;
        $table->update(['status' => TableStatus::AVAILABLE]);
        event(new TableStatusChanged($table, TableStatus::AVAILABLE));

        return $reservation->fresh();
    }

    /**
     * Mark a single confirmed reservation as no-show (staff action).
     */
    public function markNoShow(Reservation $reservation): Reservation
    {
        if ($reservation->status !== ReservationStatus::CONFIRMED) {
            throw new \InvalidArgumentException(
                "Only confirmed reservations can be marked as no-show. Current status: {$reservation->status->label()}."
            );
        }

        $this->reservationRepository->update($reservation, [
            'status' => ReservationStatus::NO_SHOW,
        ]);

        $fresh = $reservation->fresh();
        event(new ReservationNoShow($fresh));

        return $fresh;
    }

    /**
     * Auto-mark confirmed reservations as no-show when their slot has fully passed.
     * Called by the scheduler.
     */
    public function autoMarkNoShows(): int
    {
        $candidates = $this->reservationRepository->getConfirmedNoShowCandidates();
        $count      = 0;

        foreach ($candidates as $reservation) {
            $this->reservationRepository->update($reservation, [
                'status' => ReservationStatus::NO_SHOW,
            ]);
            $count++;
        }

        return $count;
    }

    /**
     * Expire pending reservations whose slots have passed.
     */
    public function expirePendingReservations(): int
    {
        $expired = $this->reservationRepository->getPendingExpiredReservations();
        $count   = 0;

        foreach ($expired as $reservation) {
            $this->reservationRepository->update($reservation, [
                'status' => ReservationStatus::EXPIRED,
            ]);
            $count++;
        }

        return $count;
    }
}
