# Velora Notification Architecture

## Delivery Channels

| Channel | Implementation | Purpose |
|---------|---------------|---------|
| `firebase` | `App\Channels\FirebaseChannel` via FCM Legacy HTTP | Push notifications to mobile/web devices |
| `mail` | Laravel built-in Mailable | Email receipts and formal communications |
| `database` | Laravel built-in DB notifications | In-app notification history / audit trail |

### Key Principle

**Firebase FCM is the source of truth for real-time user alerting.** The `database` channel exists solely for audit history and in-app inbox — never rely on polling the database notifications table for realtime delivery. Realtime UI updates are handled by broadcast events (see `REALTIME_ARCHITECTURE.md`).

---

## FCM Configuration

```env
FIREBASE_SERVER_KEY=your-fcm-legacy-server-key
FIREBASE_PROJECT_ID=your-project-id
FIREBASE_ANDROID_CHANNEL_ID=velora_notifications
```

`config/firebase.php` exposes these values.

---

## Device Token Management

Tokens are stored in `device_tokens` table. Multiple tokens per user are supported (one per device).

### Register Token

```
POST /api/v1/device-tokens
Authorization: Bearer {token}

{ "token": "fcm-device-token", "platform": "android" | "ios" | "web" }
```

### Deregister Token

```
DELETE /api/v1/device-tokens
Authorization: Bearer {token}

{ "token": "fcm-device-token" }
```

### Token Lifecycle

- `updateOrCreate` on registration (idempotent, updates platform on re-register)
- `is_active=false` on deregister (soft-deactivation, not deletion)
- `is_active=false` on FCM rejection (pruned automatically by `FirebaseService::pruneInvalidTokens()`)
- `last_used_at` updated on each successful send

---

## FCM Payload Structure

All notifications use the same standardized payload shape:

```json
{
  "notification": {
    "title": "Notification Title",
    "body": "Notification body text."
  },
  "data": {
    "type": "event_type_slug",
    "resource_id": "42",
    "additional_key": "value"
  },
  "android": {
    "notification": {
      "channel_id": "velora_notifications",
      "click_action": "FLUTTER_NOTIFICATION_CLICK"
    }
  },
  "apns": {
    "payload": {
      "aps": {
        "alert": { "title": "...", "body": "..." },
        "sound": "default",
        "badge": 1,
        "content-available": 1
      }
    }
  }
}
```

The `data.type` field is the routing key — use it in the app to navigate to the correct screen.

---

## Notification Matrix

### 1. Reservation Created

| Field | Value |
|-------|-------|
| **Trigger** | `ReservationService::create()` dispatches `ReservationCreated` event |
| **Listener** | `EventServiceProvider::$listen[ReservationCreated]` → `SendReservationCreatedNotification` |
| **Notification Class** | `App\Notifications\ReservationCreatedNotification` |
| **Recipient** | `$reservation->customer` |
| **Channels** | `database`, `mail`, `firebase` |
| **FCM `data.type`** | `reservation_created` |
| **FCM payload fields** | `reservation_id`, `restaurant_name`, `reservation_date`, `start_time`, `status` |
| **Realtime Event** | `reservation.created` on `private-user.{customerId}` + `private-restaurant.{restaurantId}` |

---

### 2. Reservation Confirmed

| Field | Value |
|-------|-------|
| **Trigger** | `ReservationService::confirm()` dispatches `ReservationConfirmed` event |
| **Listener** | `SendReservationConfirmedNotification` |
| **Notification Class** | `App\Notifications\ReservationConfirmedNotification` |
| **Recipient** | `$reservation->customer` |
| **Channels** | `database`, `mail`, `firebase` |
| **FCM `data.type`** | `reservation_confirmed` |
| **FCM payload fields** | `reservation_id`, `restaurant_name`, `reservation_date`, `start_time` |
| **Realtime Event** | *(fired via `ReservationUpdated` if status changed via update)* |

---

### 3. Reservation Cancelled

| Field | Value |
|-------|-------|
| **Trigger** | `ReservationService::cancel()` dispatches `ReservationCancelled` event |
| **Listener** | `SendReservationCancelledNotification` |
| **Notification Class** | `App\Notifications\ReservationCancelledNotification` |
| **Recipient** | `$reservation->customer` |
| **Channels** | `database`, `mail`, `firebase` |
| **FCM `data.type`** | `reservation_cancelled` |
| **FCM payload fields** | `reservation_id`, `restaurant_name`, `cancellation_reason` |
| **Realtime Event** | `reservation.cancelled` on `private-user.{customerId}` |

---

### 4. Reservation Reminder

| Field | Value |
|-------|-------|
| **Trigger** | `reservations:send-reminders` artisan command (scheduler) |
| **Notification Class** | `App\Notifications\ReservationReminderNotification` |
| **Recipient** | `$reservation->customer` |
| **Channels** | `database`, `mail`, `firebase` |
| **FCM `data.type`** | `reservation_reminder` |
| **FCM payload fields** | `reservation_id`, `restaurant_name`, `reservation_date`, `start_time`, `hours_until` |
| **Realtime Event** | None (background reminder, no UI action needed) |

---

### 5. Waiting List Promoted

| Field | Value |
|-------|-------|
| **Trigger** | `WaitingListService::promoteNext()` |
| **Notification Class** | `App\Notifications\WaitingListPromotedNotification` |
| **Recipient** | `$entry->customer` |
| **Channels** | `database`, `mail`, `firebase` |
| **FCM `data.type`** | `waiting_list_promoted` |
| **FCM payload fields** | `entry_id`, `waiting_list_id`, `branch_name`, `date`, `party_size`, `position` |
| **Realtime Event** | `waiting_list.promoted` on `private-user.{customerId}` |

---

### 6. Payment Confirmed

| Field | Value |
|-------|-------|
| **Trigger** | `PaymentService::process()` after successful payment |
| **Notification Class** | `App\Notifications\PaymentConfirmedNotification` |
| **Recipient** | `$payment->customer` |
| **Channels** | `database`, `mail`, `firebase` |
| **FCM `data.type`** | `payment_confirmed` |
| **FCM payload fields** | `payment_id`, `invoice_number`, `amount`, `currency`, `gateway` |
| **Realtime Event** | None (payment confirmed is final — FCM push is sufficient) |

---

## Queue Configuration

All notification classes call `$this->onQueue('notifications')` in their constructor. Run a dedicated worker:

```bash
php artisan queue:work --queue=notifications,default
```

This prevents notification delivery from blocking order/reservation queue jobs.

---

## Failure Handling

FCM token pruning is automatic:
- `FirebaseService` collects `registration_ids` returned as invalid by FCM
- `FirebaseChannel::send()` calls `FirebaseService::pruneInvalidTokens()` after each batch
- Invalid tokens have `is_active` set to `false` — they are excluded from future sends

No retry logic is implemented for failed FCM sends. If delivery reliability is critical, add a Laravel queue retry policy or integrate a third-party delivery tracking service.

---

## Adding a New Notification

1. Create `app/Notifications/YourNotification.php`
2. Implement `via()` returning `['database', 'mail', 'firebase']`
3. Implement `toArray()` (database), `toMail()`, and `toFirebase()` methods
4. The `toFirebase()` method must return an array: `['title' => ..., 'body' => ..., 'data' => [...]]`
5. Call `$user->notify(new YourNotification(...))` at the appropriate service layer
6. Add a row to this matrix document
