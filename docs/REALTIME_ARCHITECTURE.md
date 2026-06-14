# Velora Realtime Architecture

## Overview

Velora uses two complementary real-time delivery systems with distinct responsibilities:

| System | Technology | Purpose |
|--------|-----------|---------|
| **Push Notifications** | Firebase FCM (Legacy HTTP API) | Background alerts — delivered even when the app is closed |
| **Realtime Events** | Pusher / Laravel Reverb | Foreground UI updates — live data sync while the app is open |

These systems are independent. An event that has both a push notification AND a realtime broadcast fires both independently. Frontend code should consume both and deduplicate by event correlation fields (e.g. `reservation_id`, `order_id`).

---

## Broadcasting Infrastructure

### Broadcast Driver

```env
BROADCAST_CONNECTION=pusher   # or reverb for self-hosted
```

### Pusher Configuration

```env
PUSHER_APP_ID=your-app-id
PUSHER_APP_KEY=your-app-key
PUSHER_APP_SECRET=your-app-secret
PUSHER_APP_CLUSTER=mt1
```

### Reverb Configuration (self-hosted)

```env
REVERB_APP_ID=velora
REVERB_APP_KEY=your-key
REVERB_APP_SECRET=your-secret
REVERB_HOST=your-reverb-host
REVERB_PORT=8080
REVERB_SCHEME=https
```

### Authentication Endpoint

All channels are **private** — clients must authenticate before subscribing.

```
POST /broadcasting/auth
Authorization: Bearer {sanctum_token}
Content-Type: application/json

{ "channel_name": "private-user.42", "socket_id": "..." }
```

Laravel handles this automatically when `bootstrap/app.php` includes:
```php
->withRouting(channels: __DIR__.'/../routes/channels.php')
```

---

## Channel Definitions

All channels are `PrivateChannel`. The `private-` prefix is added automatically by Laravel Echo and Pusher client SDKs.

### `private-user.{userId}`

- **Who can subscribe:** The authenticated user whose ID matches `{userId}`.
- **Auth rule:** `(int) $user->id === $id`
- **Events received:**
  - `reservation.created`
  - `reservation.updated`
  - `reservation.confirmed`
  - `reservation.cancelled`
  - `waiting_list.promoted`
  - `order.created`
  - `order.status_changed`
  - `call.started`
  - `call.ended`

### `private-restaurant.{restaurantId}`

- **Who can subscribe:** `super-admin`, the restaurant's owner, or any manager with a branch in this restaurant.
- **Auth rule:** Role-checked against `restaurants` pivot / `branch.managers` pivot.
- **Events received:**
  - `order.created`
  - `order.status_changed`
  - `reservation.created`
  - `reservation.updated`
  - `reservation.no_show`

### `private-hall.{hallId}`

- **Who can subscribe:** `super-admin`, or authenticated restaurant staff (owner/manager) for the restaurant that owns this hall.
- **Auth rule:** Resolves `Hall → Branch → Restaurant`, then checks staff membership.
- **Events received:**
  - `table.status_changed`

### `private-order.{orderId}`

- **Who can subscribe:** The customer who placed the order, or restaurant staff (owner/manager) for that restaurant.
- **Auth rule:** `$order->customer_id === $user->id` OR staff role check.
- **Events received:**
  - `order.status_changed`

### `private-chat.{chatId}` *(scaffolded)*

- **Who can subscribe:** Participants in the chat session (pending Chat feature implementation).
- **Auth rule:** Returns `false` until Chat model wires participant lookup.
- **Events received:**
  - `message.sent`
  - `message.read`
  - `user.typing`

---

## Event Reference

### `reservation.created`
**Channel:** `private-user.{customerId}`, `private-restaurant.{restaurantId}`
**Class:** `App\Events\ReservationCreated`

```json
{
  "reservation": {
    "id": 42,
    "customer_id": 7,
    "restaurant_id": 3,
    "branch_id": 5,
    "hall_id": 2,
    "table_id": 11,
    "reservation_date": "2026-06-20",
    "start_time": "19:00",
    "end_time": "21:00",
    "guest_count": 4,
    "status": "pending",
    "special_requests": "Window table preferred"
  }
}
```

---

### `reservation.updated`
**Channel:** `private-user.{customerId}`, `private-restaurant.{restaurantId}`
**Class:** `App\Events\ReservationUpdated`

```json
{
  "reservation": {
    "id": 42,
    "status": "confirmed",
    "reservation_date": "2026-06-20",
    "start_time": "19:30",
    "end_time": "21:30",
    "guest_count": 5
  }
}
```

---

### `reservation.no_show`
**Channel:** `private-restaurant.{restaurantId}`
**Class:** `App\Events\ReservationNoShow`

```json
{
  "reservation": {
    "id": 42,
    "customer_id": 7,
    "status": "no_show",
    "reservation_date": "2026-06-20",
    "start_time": "19:00"
  }
}
```

---

### `order.created`
**Channel:** `private-user.{customerId}`, `private-restaurant.{restaurantId}`
**Class:** `App\Events\OrderCreated`

```json
{
  "order": {
    "id": 101,
    "customer_id": 7,
    "restaurant_id": 3,
    "branch_id": 5,
    "type": "dine_in",
    "status": "pending",
    "total_amount": 149.50,
    "items": [
      { "menu_item_id": 9, "name": "Grilled Salmon", "quantity": 2, "unit_price": 55.00 }
    ]
  }
}
```

---

### `order.status_changed`
**Channel:** `private-user.{customerId}`, `private-restaurant.{restaurantId}`, `private-order.{orderId}`
**Class:** `App\Events\OrderStatusChanged`

```json
{
  "order": { "id": 101, "restaurant_id": 3 },
  "old_status": "pending",
  "new_status": "accepted",
  "changed_at": "2026-06-14T18:05:00Z"
}
```

---

### `waiting_list.promoted`
**Channel:** `private-user.{customerId}`
**Class:** `App\Events\WaitingListPromoted`

```json
{
  "entry": {
    "id": 15,
    "customer_id": 7,
    "position": 1,
    "party_size": 4,
    "status": "notified",
    "notified_at": "2026-06-14T18:00:00Z"
  }
}
```

---

### `table.status_changed`
**Channel:** `private-hall.{hallId}`
**Class:** `App\Events\TableStatusChanged`

```json
{
  "table": {
    "id": 11,
    "name": "T-4",
    "hall_id": 2,
    "status": "available"
  },
  "new_status": "available"
}
```

---

### `message.sent` *(scaffolded)*
**Channel:** `private-chat.{chatId}`
**Class:** `App\Events\MessageSent`

```json
{
  "message": {
    "id": 200,
    "chat_id": 8,
    "sender_id": 7,
    "body": "Hello!",
    "sent_at": "2026-06-14T18:01:00Z"
  }
}
```

---

### `message.read` *(scaffolded)*
**Channel:** `private-chat.{chatId}`
**Class:** `App\Events\MessageRead`

```json
{
  "message_id": 200,
  "chat_id": 8,
  "read_by": 12,
  "read_at": "2026-06-14T18:02:00Z"
}
```

---

### `user.typing` *(scaffolded)*
**Channel:** `private-chat.{chatId}`
**Class:** `App\Events\UserTyping`

```json
{
  "chat_id": 8,
  "user_id": 7,
  "is_typing": true
}
```

---

### `call.started` *(scaffolded)*
**Channel:** `private-user.{recipientId}`
**Class:** `App\Events\CallStarted`

```json
{
  "call_id": "uuid-here",
  "caller_id": 7,
  "recipient_id": 12,
  "type": "video",
  "started_at": "2026-06-14T18:03:00Z"
}
```

---

### `call.ended` *(scaffolded)*
**Channel:** `private-user.{callerId}`, `private-user.{recipientId}`
**Class:** `App\Events\CallEnded`

```json
{
  "call_id": "uuid-here",
  "reason": "ended",
  "duration_seconds": 182,
  "ended_at": "2026-06-14T18:06:00Z"
}
```

`reason` values: `accepted` | `rejected` | `missed` | `ended`

---

## Queue Configuration

All broadcast events implement `ShouldBroadcast` and are dispatched through the queue for non-blocking request handling.

```env
QUEUE_CONNECTION=database
```

Run queue workers to process broadcast events:

```bash
php artisan queue:work --queue=default,notifications
```

---

## Scaffolded Events

Events marked *(scaffolded)* have been created as fully-typed PHP classes but are not yet wired to service logic because the underlying Chat and Call features are pending implementation. Once those services are built, call `event(new MessageSent(...))` etc. at the appropriate points. Channel authorization for `chat.{chatId}` currently returns `false` as a security default.
