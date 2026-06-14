<?php

namespace App\DTOs\Reservation;

class CreateReservationDTO
{
    public function __construct(
        public readonly int $customerId,
        public readonly int $restaurantId,
        public readonly int $branchId,
        public readonly int $hallId,
        public readonly int $tableId,
        public readonly string $reservationDate,
        public readonly string $startTime,
        public readonly string $endTime,
        public readonly int $guestCount,
        public readonly ?string $specialRequests = null,
        public readonly array $guests = [],
    ) {}

    public static function fromRequest(array $data, int $customerId): self
    {
        return new self(
            customerId:       $customerId,
            restaurantId:     $data['restaurant_id'],
            branchId:         $data['branch_id'],
            hallId:           $data['hall_id'],
            tableId:          $data['table_id'],
            reservationDate:  $data['reservation_date'],
            startTime:        $data['start_time'],
            endTime:          $data['end_time'],
            guestCount:       $data['guest_count'],
            specialRequests:  $data['special_requests'] ?? null,
            guests:           $data['guests'] ?? [],
        );
    }
}
