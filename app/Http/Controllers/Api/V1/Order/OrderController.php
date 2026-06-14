<?php

namespace App\Http\Controllers\Api\V1\Order;

use App\Enums\OrderStatus;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Restaurant;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function __construct(private readonly OrderService $orderService) {}

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'restaurant_id'          => ['required', 'integer', 'exists:restaurants,id'],
            'branch_id'              => ['required', 'integer', 'exists:restaurant_branches,id'],
            'reservation_id'         => ['nullable', 'integer', 'exists:reservations,id'],
            'table_id'               => ['nullable', 'integer', 'exists:tables,id'],
            'type'                   => ['required', Rule::in(['dine_in','takeaway','delivery'])],
            'notes'                  => ['nullable', 'string'],
            'coupon_code'            => ['nullable', 'string'],
            'delivery_fee'           => ['nullable', 'numeric'],
            'items'                  => ['required', 'array', 'min:1'],
            'items.*.menu_item_id'   => ['required', 'integer', 'exists:menu_items,id'],
            'items.*.variant_id'     => ['nullable', 'integer', 'exists:menu_variants,id'],
            'items.*.quantity'       => ['required', 'integer', 'min:1'],
            'items.*.notes'          => ['nullable', 'string'],
            'items.*.addons'         => ['nullable', 'array'],
            'items.*.addons.*.addon_id' => ['required_with:items.*.addons', 'integer', 'exists:menu_addons,id'],
            'items.*.addons.*.quantity' => ['nullable', 'integer', 'min:1'],
            'items.*.addons.*.price'    => ['nullable', 'numeric'],
        ]);

        $order = $this->orderService->create($request->user(), $data);

        return ApiResponse::created($order, 'Order placed successfully.');
    }

    public function show(Order $order): JsonResponse
    {
        $this->authorize('view', $order);

        $order->load(['items.menuItem', 'items.variant', 'items.addons.addon', 'statusHistories.changedBy:id,name', 'customer:id,name,phone']);

        return ApiResponse::success($order, 'Order retrieved.');
    }

    public function myOrders(Request $request): JsonResponse
    {
        $orders = $this->orderService->getCustomerOrders(
            $request->user()->id,
            $request->only(['status', 'type']),
            $request->integer('per_page', 15)
        );

        return ApiResponse::success($orders, 'Your orders retrieved.');
    }

    public function restaurantOrders(Request $request, Restaurant $restaurant): JsonResponse
    {
        $this->authorize('update', $restaurant);

        $orders = $this->orderService->getRestaurantOrders(
            $restaurant->id,
            $request->only(['branch_id', 'status', 'type', 'date']),
            $request->integer('per_page', 20)
        );

        return ApiResponse::success($orders, 'Restaurant orders retrieved.');
    }

    public function transition(Request $request, Order $order): JsonResponse
    {
        $this->authorize('update', $order->restaurant);

        $data = $request->validate([
            'status' => ['required', Rule::enum(OrderStatus::class)],
            'note'   => ['nullable', 'string'],
        ]);

        $updated = $this->orderService->transition(
            $order,
            OrderStatus::from($data['status']),
            $request->user()->id,
            $data['note'] ?? null
        );

        return ApiResponse::success($updated, "Order status updated to {$updated->status->label()}.");
    }

    public function cancel(Request $request, Order $order): JsonResponse
    {
        $this->authorize('cancel', $order);

        $data = $request->validate(['reason' => ['nullable', 'string', 'max:500']]);

        $updated = $this->orderService->cancel($order, $data['reason'] ?? 'Cancelled by customer', $request->user()->id);

        return ApiResponse::success($updated, 'Order cancelled.');
    }
}
