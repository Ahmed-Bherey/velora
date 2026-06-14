<?php

namespace App\Http\Controllers\Api\V1;

use App\DTOs\Reservation\CreateReservationDTO;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Reservation\CancelReservationRequest;
use App\Http\Requests\Reservation\StoreReservationRequest;
use App\Http\Requests\Reservation\UpdateReservationRequest;
use App\Http\Resources\Reservation\ReservationResource;
use App\Interfaces\Repositories\ReservationRepositoryInterface;
use App\Models\Reservation;
use App\Models\Restaurant;
use App\Services\ReservationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReservationController extends Controller
{
    public function __construct(
        private readonly ReservationService $reservationService,
        private readonly ReservationRepositoryInterface $reservationRepository,
    ) {}

    /**
     * @OA\Post(
     *     path="/api/v1/reservations",
     *     tags={"Reservations"},
     *     summary="Create a reservation",
     *     security={{"sanctum":{}}},
     *     @OA\Response(response=201, description="Reservation created")
     * )
     */
    public function store(StoreReservationRequest $request): JsonResponse
    {
        $dto = CreateReservationDTO::fromRequest($request->validated(), $request->user()->id);

        $reservation = $this->reservationService->create($dto);

        return ApiResponse::created(new ReservationResource($reservation), 'Reservation created successfully.');
    }

    /**
     * @OA\Get(
     *     path="/api/v1/reservations/{id}",
     *     tags={"Reservations"},
     *     summary="Get reservation details",
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Reservation details")
     * )
     */
    public function show(Request $request, Reservation $reservation): JsonResponse
    {
        $this->authorize('view', $reservation);

        return ApiResponse::success(
            new ReservationResource($reservation->load(['customer', 'restaurant', 'branch', 'hall', 'table', 'guests'])),
            'Reservation retrieved.'
        );
    }

    /**
     * @OA\Post(
     *     path="/api/v1/reservations/{id}/cancel",
     *     tags={"Reservations"},
     *     summary="Cancel a reservation",
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Reservation cancelled")
     * )
     */
    public function update(UpdateReservationRequest $request, Reservation $reservation): JsonResponse
    {
        $updated = $this->reservationService->update($reservation, $request->validated());

        return ApiResponse::success(new ReservationResource($updated), 'Reservation updated successfully.');
    }

    public function cancel(CancelReservationRequest $request, Reservation $reservation): JsonResponse
    {
        $this->authorize('cancel', $reservation);

        $updated = $this->reservationService->cancel($reservation, $request->reason);

        return ApiResponse::success(new ReservationResource($updated), 'Reservation cancelled successfully.');
    }

    /**
     * @OA\Post(
     *     path="/api/v1/reservations/{id}/confirm",
     *     tags={"Reservations"},
     *     summary="Confirm a reservation (staff only)",
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Reservation confirmed")
     * )
     */
    public function confirm(Request $request, Reservation $reservation): JsonResponse
    {
        $this->authorize('confirm', $reservation);

        $updated = $this->reservationService->confirm($reservation);

        return ApiResponse::success(new ReservationResource($updated), 'Reservation confirmed.');
    }

    /**
     * @OA\Post(
     *     path="/api/v1/reservations/{id}/check-in",
     *     tags={"Reservations"},
     *     summary="Check in a reservation (staff only)",
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Checked in")
     * )
     */
    public function checkIn(Request $request, Reservation $reservation): JsonResponse
    {
        $this->authorize('checkIn', $reservation);

        $updated = $this->reservationService->checkIn($reservation);

        return ApiResponse::success(new ReservationResource($updated), 'Customer checked in.');
    }

    public function noShow(Request $request, Reservation $reservation): JsonResponse
    {
        $this->authorize('noShow', $reservation);

        $updated = $this->reservationService->markNoShow($reservation);

        return ApiResponse::success(new ReservationResource($updated), 'Reservation marked as no-show.');
    }

    /**
     * @OA\Get(
     *     path="/api/v1/reservations/my",
     *     tags={"Reservations"},
     *     summary="Get the authenticated customer's reservations",
     *     security={{"sanctum":{}}},
     *     @OA\Response(response=200, description="Customer reservations")
     * )
     */
    public function myReservations(Request $request): JsonResponse
    {
        $reservations = $this->reservationRepository->getCustomerReservations(
            $request->user()->id,
            $request->only(['status', 'from_date', 'to_date']),
            $request->integer('per_page', 15)
        );

        return ApiResponse::success(
            ReservationResource::collection($reservations),
            'Your reservations retrieved.'
        );
    }

    /**
     * @OA\Get(
     *     path="/api/v1/restaurants/{restaurant}/reservations",
     *     tags={"Reservations"},
     *     summary="Get reservations for a restaurant (staff only)",
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(name="restaurant", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Restaurant reservations")
     * )
     */
    public function restaurantReservations(Request $request, Restaurant $restaurant): JsonResponse
    {
        $this->authorize('viewRestaurantReservations', [Reservation::class, $restaurant->id]);

        $reservations = $this->reservationRepository->getRestaurantReservations(
            $restaurant->id,
            $request->only(['branch_id', 'status', 'date', 'from_date', 'to_date']),
            $request->integer('per_page', 15)
        );

        return ApiResponse::success(
            ReservationResource::collection($reservations),
            'Restaurant reservations retrieved.'
        );
    }
}
