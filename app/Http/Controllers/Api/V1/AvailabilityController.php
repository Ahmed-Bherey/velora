<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Resources\Table\TableResource;
use App\Services\AvailabilityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AvailabilityController extends Controller
{
    public function __construct(private readonly AvailabilityService $availabilityService) {}

    /**
     * @OA\Get(
     *     path="/api/v1/availability/tables",
     *     tags={"Availability"},
     *     summary="Get available tables for a branch/date/time/capacity",
     *     @OA\Parameter(name="branch_id",  in="query", required=true, @OA\Schema(type="integer")),
     *     @OA\Parameter(name="date",       in="query", required=true, @OA\Schema(type="string", format="date")),
     *     @OA\Parameter(name="start_time", in="query", required=true, @OA\Schema(type="string")),
     *     @OA\Parameter(name="end_time",   in="query", required=true, @OA\Schema(type="string")),
     *     @OA\Parameter(name="capacity",   in="query", required=true, @OA\Schema(type="integer")),
     *     @OA\Parameter(name="hall_id",    in="query", @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Available tables")
     * )
     */
    public function availableTables(Request $request): JsonResponse
    {
        $request->validate([
            'branch_id'  => ['required', 'integer', 'exists:restaurant_branches,id'],
            'date'       => ['required', 'date', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time'   => ['required', 'date_format:H:i', 'after:start_time'],
            'capacity'   => ['required', 'integer', 'min:1'],
            'hall_id'    => ['nullable', 'integer', 'exists:halls,id'],
        ]);

        $tables = $this->availabilityService->getAvailableTables(
            branchId:  $request->integer('branch_id'),
            date:      $request->date,
            startTime: $request->start_time,
            endTime:   $request->end_time,
            capacity:  $request->integer('capacity'),
            hallId:    $request->integer('hall_id') ?: null,
        );

        return ApiResponse::success([
            'count'  => $tables->count(),
            'tables' => TableResource::collection($tables),
        ], 'Available tables retrieved.');
    }

    /**
     * @OA\Get(
     *     path="/api/v1/availability/time-slots",
     *     tags={"Availability"},
     *     summary="Get available time slots for a branch/date/capacity",
     *     @OA\Parameter(name="branch_id",        in="query", required=true, @OA\Schema(type="integer")),
     *     @OA\Parameter(name="date",             in="query", required=true, @OA\Schema(type="string", format="date")),
     *     @OA\Parameter(name="capacity",         in="query", required=true, @OA\Schema(type="integer")),
     *     @OA\Parameter(name="duration_minutes", in="query", @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Available time slots")
     * )
     */
    public function availableTimeSlots(Request $request): JsonResponse
    {
        $request->validate([
            'branch_id'        => ['required', 'integer', 'exists:restaurant_branches,id'],
            'date'             => ['required', 'date', 'after_or_equal:today'],
            'capacity'         => ['required', 'integer', 'min:1'],
            'duration_minutes' => ['nullable', 'integer', 'min:30', 'max:480'],
        ]);

        $slots = $this->availabilityService->getAvailableTimeSlots(
            branchId:        $request->integer('branch_id'),
            date:            $request->date,
            capacity:        $request->integer('capacity'),
            durationMinutes: $request->integer('duration_minutes', 90),
        );

        return ApiResponse::success([
            'date'  => $request->date,
            'slots' => $slots,
        ], 'Available time slots retrieved.');
    }

    /**
     * @OA\Get(
     *     path="/api/v1/availability/alternatives",
     *     tags={"Availability"},
     *     summary="Get alternative tables or time slots",
     *     @OA\Parameter(name="branch_id",    in="query", required=true, @OA\Schema(type="integer")),
     *     @OA\Parameter(name="date",         in="query", required=true, @OA\Schema(type="string", format="date")),
     *     @OA\Parameter(name="start_time",   in="query", required=true, @OA\Schema(type="string")),
     *     @OA\Parameter(name="end_time",     in="query", required=true, @OA\Schema(type="string")),
     *     @OA\Parameter(name="capacity",     in="query", required=true, @OA\Schema(type="integer")),
     *     @OA\Parameter(name="exclude_table_id", in="query", @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Alternative options")
     * )
     */
    public function alternatives(Request $request): JsonResponse
    {
        $request->validate([
            'branch_id'        => ['required', 'integer', 'exists:restaurant_branches,id'],
            'date'             => ['required', 'date'],
            'start_time'       => ['required', 'date_format:H:i'],
            'end_time'         => ['required', 'date_format:H:i'],
            'capacity'         => ['required', 'integer', 'min:1'],
            'exclude_table_id' => ['nullable', 'integer'],
            'duration_minutes' => ['nullable', 'integer', 'min:30'],
        ]);

        $alternativeTables = $this->availabilityService->getAlternativeTables(
            branchId:       $request->integer('branch_id'),
            date:           $request->date,
            startTime:      $request->start_time,
            endTime:        $request->end_time,
            capacity:       $request->integer('capacity'),
            excludeTableId: $request->integer('exclude_table_id', 0),
        );

        $alternativeSlots = $this->availabilityService->getAlternativeTimeSlots(
            branchId:           $request->integer('branch_id'),
            date:               $request->date,
            preferredStartTime: $request->start_time,
            capacity:           $request->integer('capacity'),
            durationMinutes:    $request->integer('duration_minutes', 90),
        );

        return ApiResponse::success([
            'alternative_tables' => TableResource::collection($alternativeTables),
            'alternative_slots'  => array_values($alternativeSlots),
        ], 'Alternatives retrieved.');
    }
}
