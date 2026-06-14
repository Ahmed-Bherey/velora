<?php

namespace App\Http\Controllers\Api\V1\Event;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\GroupReservation;
use App\Models\Restaurant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GroupBookingController extends Controller
{
    /**
     * List all group bookings for a restaurant (staff / owner only).
     */
    public function index(Request $request, Restaurant $restaurant): JsonResponse
    {
        $this->authorize('update', $restaurant);

        $bookings = GroupReservation::with(['customer:id,name,email,phone', 'tables:id,name,capacity'])
            ->where('restaurant_id', $restaurant->id)
            ->when($request->branch_id, fn ($q) => $q->where('branch_id', $request->branch_id))
            ->when($request->status,    fn ($q) => $q->where('status', $request->status))
            ->when($request->date,      fn ($q) => $q->where('reservation_date', $request->date))
            ->orderByDesc('reservation_date')
            ->paginate($request->integer('per_page', 15));

        return ApiResponse::success($bookings, 'Group bookings retrieved.');
    }

    /**
     * Create a group booking (any authenticated user).
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'restaurant_id'    => ['required', 'integer', 'exists:restaurants,id'],
            'branch_id'        => ['required', 'integer', 'exists:restaurant_branches,id'],
            'name'             => ['required', 'string', 'max:255'],
            'description'      => ['nullable', 'string'],
            'reservation_date' => ['required', 'date', 'after_or_equal:today'],
            'start_time'       => ['required', 'date_format:H:i'],
            'end_time'         => ['required', 'date_format:H:i', 'after:start_time'],
            'guest_count'      => ['required', 'integer', 'min:1'],
            'table_ids'        => ['required', 'array', 'min:1'],
            'table_ids.*'      => ['integer', 'exists:tables,id'],
            'deposit_amount'   => ['nullable', 'numeric', 'min:0'],
            'special_requests' => ['nullable', 'string', 'max:1000'],
        ]);

        $booking = DB::transaction(function () use ($data, $request) {
            $booking = GroupReservation::create([
                'customer_id'      => $request->user()->id,
                'restaurant_id'    => $data['restaurant_id'],
                'branch_id'        => $data['branch_id'],
                'name'             => $data['name'],
                'description'      => $data['description'] ?? null,
                'reservation_date' => $data['reservation_date'],
                'start_time'       => $data['start_time'],
                'end_time'         => $data['end_time'],
                'guest_count'      => $data['guest_count'],
                'deposit_amount'   => $data['deposit_amount'] ?? 0,
                'special_requests' => $data['special_requests'] ?? null,
                'status'           => 'pending',
            ]);

            $booking->tables()->attach($data['table_ids']);

            return $booking;
        });

        return ApiResponse::created(
            $booking->load(['customer:id,name', 'tables:id,name,capacity']),
            'Group booking created successfully.'
        );
    }

    /**
     * View a single group booking.
     * Only the booking owner or restaurant staff may view it.
     */
    public function show(Request $request, GroupReservation $groupReservation): JsonResponse
    {
        $this->authorize('view', $groupReservation);

        return ApiResponse::success(
            $groupReservation->load([
                'customer:id,name,email,phone',
                'restaurant:id,name',
                'branch:id,name,address',
                'tables:id,name,capacity,shape',
            ]),
            'Group booking retrieved.'
        );
    }

    /**
     * Confirm a group booking (restaurant staff only).
     */
    public function confirm(Request $request, GroupReservation $groupReservation): JsonResponse
    {
        $this->authorize('confirm', $groupReservation);

        $groupReservation->update(['status' => 'confirmed']);

        return ApiResponse::success($groupReservation->fresh(), 'Group booking confirmed.');
    }

    /**
     * Cancel a group booking (owner or restaurant staff).
     */
    public function cancel(Request $request, GroupReservation $groupReservation): JsonResponse
    {
        $this->authorize('cancel', $groupReservation);

        $groupReservation->update(['status' => 'cancelled']);

        return ApiResponse::success($groupReservation->fresh(), 'Group booking cancelled.');
    }

    /**
     * List the authenticated user's own group bookings.
     */
    public function myGroupBookings(Request $request): JsonResponse
    {
        $bookings = GroupReservation::where('customer_id', $request->user()->id)
            ->with(['restaurant:id,name,logo', 'branch:id,name', 'tables:id,name'])
            ->orderByDesc('reservation_date')
            ->paginate($request->integer('per_page', 15));

        return ApiResponse::success($bookings, 'Your group bookings retrieved.');
    }
}
