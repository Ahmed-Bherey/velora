<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Events\OrderCreated;
use App\Events\OrderStatusChanged;
use App\Notifications\OrderStatusChangedNotification;
use App\Models\MenuItem;
use App\Models\MenuVariant;
use App\Models\Order;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class OrderService
{
    public function __construct(private readonly LoyaltyService $loyaltyService) {}

    public function create(User $customer, array $data): Order
    {
        return DB::transaction(function () use ($customer, $data) {
            $order = Order::create([
                'customer_id'   => $customer->id,
                'restaurant_id' => $data['restaurant_id'],
                'branch_id'     => $data['branch_id'],
                'reservation_id'=> $data['reservation_id'] ?? null,
                'table_id'      => $data['table_id'] ?? null,
                'type'          => OrderType::from($data['type'] ?? 'dine_in'),
                'status'        => OrderStatus::PENDING,
                'notes'         => $data['notes'] ?? null,
                'coupon_code'   => $data['coupon_code'] ?? null,
                'delivery_fee'  => $data['delivery_fee'] ?? 0,
            ]);

            foreach ($data['items'] as $itemData) {
                $menuItem = MenuItem::findOrFail($itemData['menu_item_id']);
                $variant  = isset($itemData['variant_id'])
                    ? MenuVariant::findOrFail($itemData['variant_id'])
                    : null;

                $unitPrice  = $variant ? $variant->price : $menuItem->base_price;
                $qty        = $itemData['quantity'] ?? 1;
                $totalPrice = $unitPrice * $qty;

                // Add addon prices
                $addonTotal = 0;
                if (!empty($itemData['addons'])) {
                    foreach ($itemData['addons'] as $addon) {
                        $addonTotal += ($addon['price'] ?? 0) * ($addon['quantity'] ?? 1);
                    }
                }
                $totalPrice += $addonTotal * $qty;

                $orderItem = $order->items()->create([
                    'menu_item_id' => $menuItem->id,
                    'variant_id'   => $variant?->id,
                    'quantity'     => $qty,
                    'unit_price'   => $unitPrice,
                    'total_price'  => $totalPrice,
                    'notes'        => $itemData['notes'] ?? null,
                ]);

                if (!empty($itemData['addons'])) {
                    foreach ($itemData['addons'] as $addon) {
                        $orderItem->addons()->create([
                            'addon_id' => $addon['addon_id'],
                            'quantity' => $addon['quantity'] ?? 1,
                            'price'    => $addon['price'] ?? 0,
                        ]);
                    }
                }
            }

            $order->recalculateTotals();
            $this->recordStatusHistory($order, null, OrderStatus::PENDING, $customer->id);

            $loaded = $order->load(['items.menuItem', 'items.variant', 'items.addons']);

            event(new OrderCreated($loaded));

            return $loaded;
        });
    }

    public function transition(Order $order, OrderStatus $newStatus, ?int $changedBy = null, ?string $note = null): Order
    {
        if (!$order->status->canTransitionTo($newStatus)) {
            throw new \InvalidArgumentException(
                "Cannot transition order from {$order->status->label()} to {$newStatus->label()}."
            );
        }

        $oldStatus = $order->status;
        $updates   = ['status' => $newStatus];

        match ($newStatus) {
            OrderStatus::ACCEPTED  => $updates['accepted_at'] = now(),
            OrderStatus::READY     => $updates['ready_at'] = now(),
            OrderStatus::COMPLETED => $updates['completed_at'] = now(),
            OrderStatus::CANCELLED => array_merge($updates, ['cancelled_at' => now()]),
            default                => null,
        };

        $order->update($updates);
        $this->recordStatusHistory($order, $oldStatus, $newStatus, $changedBy, $note);

        // Award loyalty points on completion
        if ($newStatus === OrderStatus::COMPLETED) {
            $this->loyaltyService->awardOrderPoints($order);
        }

        $fresh = $order->fresh();
        event(new OrderStatusChanged($fresh, $oldStatus, $newStatus));

        // Push notification to the customer (not staff-initiated background changes)
        $fresh->customer?->notify(new OrderStatusChangedNotification($fresh, $newStatus));

        return $fresh;
    }

    public function cancel(Order $order, string $reason, ?int $cancelledBy = null): Order
    {
        return $this->transition($order, OrderStatus::CANCELLED, $cancelledBy, $reason);
    }

    public function getCustomerOrders(int $customerId, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Order::with(['restaurant:id,name,logo', 'branch:id,name', 'items.menuItem:id,name,image'])
            ->where('customer_id', $customerId);

        if (!empty($filters['status'])) $query->where('status', $filters['status']);
        if (!empty($filters['type']))   $query->where('type', $filters['type']);

        return $query->latest()->paginate($perPage);
    }

    public function getRestaurantOrders(int $restaurantId, array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        $query = Order::with(['customer:id,name,phone', 'table:id,name', 'items.menuItem'])
            ->where('restaurant_id', $restaurantId);

        if (!empty($filters['branch_id'])) $query->where('branch_id', $filters['branch_id']);
        if (!empty($filters['status']))    $query->where('status', $filters['status']);
        if (!empty($filters['type']))      $query->where('type', $filters['type']);
        if (!empty($filters['date']))      $query->whereDate('created_at', $filters['date']);

        return $query->latest()->paginate($perPage);
    }

    private function recordStatusHistory(Order $order, ?OrderStatus $from, OrderStatus $to, ?int $userId, ?string $note = null): void
    {
        $order->statusHistories()->create([
            'changed_by'  => $userId,
            'from_status' => $from?->value,
            'to_status'   => $to->value,
            'note'        => $note,
        ]);
    }
}
