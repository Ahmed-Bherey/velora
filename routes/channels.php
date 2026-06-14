<?php

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Facades\Broadcast;

/*
|--------------------------------------------------------------------------
| Broadcast Channel Definitions
|--------------------------------------------------------------------------
|
| All sensitive data is on private channels. Every callback must return
| true to authorize or false/null to deny. Never return user data here —
| just a boolean authorization decision.
|
| Channel naming convention:
|   private-{resource}.{id}
|
| The "private-" prefix is added automatically by Laravel Echo / Pusher
| clients when subscribing to a PrivateChannel.
|
*/

// ── User private channel ──────────────────────────────────────────────────
// Receives: reservation lifecycle, payment confirmed, waiting list promoted,
//           order status changes, incoming calls.
Broadcast::channel('user.{id}', function ($user, int $id) {
    return (int) $user->id === $id;
});

// ── Restaurant channel ────────────────────────────────────────────────────
// Receives: new orders, order status changes, reservation activity,
//           table status changes (staff-facing dashboard).
Broadcast::channel('restaurant.{restaurantId}', function ($user, int $restaurantId) {
    if ($user->hasRole('super-admin')) {
        return true;
    }

    if ($user->hasRole('restaurant-owner')) {
        return $user->restaurants()->where('id', $restaurantId)->exists();
    }

    if ($user->hasRole('restaurant-manager')) {
        return \App\Models\Restaurant::where('id', $restaurantId)
            ->whereHas('branches.managers', fn ($q) => $q->where('user_id', $user->id))
            ->exists();
    }

    return false;
});

// ── Hall channel ──────────────────────────────────────────────────────────
// Receives: TableStatusChanged (table available / occupied / reserved).
// Restricted to authenticated staff of the owning restaurant.
Broadcast::channel('hall.{hallId}', function ($user, int $hallId) {
    if ($user->hasRole('super-admin')) {
        return true;
    }

    $hall = \App\Models\Hall::with('branch.restaurant')->find($hallId);
    if (!$hall) {
        return false;
    }

    $restaurantId = $hall->branch->restaurant_id;

    if ($user->hasRole('restaurant-owner')) {
        return $user->restaurants()->where('id', $restaurantId)->exists();
    }

    if ($user->hasRole('restaurant-manager')) {
        return \App\Models\Restaurant::where('id', $restaurantId)
            ->whereHas('branches.managers', fn ($q) => $q->where('user_id', $user->id))
            ->exists();
    }

    return false;
});

// ── Order channel ─────────────────────────────────────────────────────────
// Receives: OrderStatusChanged — the customer who placed the order can
// subscribe to track their specific order's lifecycle in real time.
Broadcast::channel('order.{orderId}', function ($user, int $orderId) {
    $order = Order::find($orderId);
    if (!$order) {
        return false;
    }

    if ($user->hasRole('super-admin')) {
        return true;
    }

    // Customer who placed the order
    if ($order->customer_id === $user->id) {
        return true;
    }

    // Restaurant staff
    if ($user->hasRole(['restaurant-owner', 'restaurant-manager'])) {
        return $user->restaurants()->where('id', $order->restaurant_id)->exists();
    }

    return false;
});

// ── Chat channel ──────────────────────────────────────────────────────────
// Receives: MessageSent, MessageRead, UserTyping.
// Pending: wire to Chat model once the Chat feature is implemented.
// Authorization placeholder: allows both participants in a chat session.
Broadcast::channel('chat.{chatId}', function ($user, int $chatId) {
    // TODO: resolve chat participants from Chat model and check user membership.
    // Returning false until Chat feature is implemented to prevent open access.
    return false;
});
