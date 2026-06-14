<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\CustomerNote;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\Reservation;
use App\Models\Restaurant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerProfileController extends Controller
{
    // ── Favorite Meals ───────────────────────────

    public function favoriteMeals(Request $request): JsonResponse
    {
        $meals = $request->user()
            ->favoriteMeals()
            ->with(['category:id,name', 'restaurant:id,name'])
            ->paginate($request->integer('per_page', 20));

        return ApiResponse::success($meals, 'Favourite meals retrieved.');
    }

    public function addFavoriteMeal(Request $request, MenuItem $item): JsonResponse
    {
        $exists = $request->user()->favoriteMeals()->where('menu_item_id', $item->id)->exists();

        if ($exists) {
            return ApiResponse::error('Item is already in your favourite meals.', null, 409);
        }

        $request->user()->favoriteMeals()->attach($item->id);
        return ApiResponse::success(null, 'Added to favourite meals.');
    }

    public function removeFavoriteMeal(Request $request, MenuItem $item): JsonResponse
    {
        $request->user()->favoriteMeals()->detach($item->id);
        return ApiResponse::noContent('Removed from favourite meals.');
    }

    // ── Order History ────────────────────────────

    public function orderHistory(Request $request): JsonResponse
    {
        $orders = Order::where('customer_id', $request->user()->id)
            ->with(['restaurant:id,name,logo', 'branch:id,name', 'items.menuItem:id,name,image'])
            ->whereIn('status', ['completed', 'cancelled'])
            ->latest()
            ->paginate($request->integer('per_page', 15));

        return ApiResponse::success($orders, 'Order history retrieved.');
    }

    // ── Reservation History ───────────────────────

    public function reservationHistory(Request $request): JsonResponse
    {
        $reservations = Reservation::where('customer_id', $request->user()->id)
            ->with(['restaurant:id,name,logo', 'branch:id,name'])
            ->whereIn('status', ['completed', 'cancelled', 'expired'])
            ->latest('reservation_date')
            ->paginate($request->integer('per_page', 15));

        return ApiResponse::success($reservations, 'Reservation history retrieved.');
    }

    // ── Customer Notes (for restaurant staff) ─────

    public function storeNote(Request $request, Restaurant $restaurant): JsonResponse
    {
        $this->authorize('update', $restaurant);

        $data = $request->validate([
            'customer_id' => ['required', 'integer', 'exists:users,id'],
            'note'        => ['required', 'string', 'max:1000'],
        ]);

        $note = \App\Models\CustomerNote::create([
            'customer_id'   => $data['customer_id'],
            'restaurant_id' => $restaurant->id,
            'added_by'      => $request->user()->id,
            'note'          => $data['note'],
        ]);

        return ApiResponse::created($note->load('addedBy:id,name'), 'Note added.');
    }

    public function customerNotes(Request $request, Restaurant $restaurant): JsonResponse
    {
        $this->authorize('update', $restaurant);

        $request->validate(['customer_id' => ['required', 'integer', 'exists:users,id']]);

        $notes = \App\Models\CustomerNote::where('restaurant_id', $restaurant->id)
            ->where('customer_id', $request->customer_id)
            ->with('addedBy:id,name')
            ->latest()
            ->get();

        return ApiResponse::success($notes, 'Customer notes retrieved.');
    }
}
