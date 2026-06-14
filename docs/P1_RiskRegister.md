# P1 Risk Register

**Date:** 2026-06-11  
**Source:** P1 Completion Audit (direct code inspection)  
**Format:** Each risk is rated on Likelihood (1–5) × Impact (1–5) = Exposure Score (1–25)

---

## Risk Summary Table

| ID | Risk | Likelihood | Impact | Exposure | Priority |
|---|---|---|---|---|---|
| R-001 | Order transition non-functional for all non-super-admins | 5 | 5 | 25 | 🔴 P0 |
| R-002 | Payment refund endpoint unguarded | 4 | 5 | 20 | 🔴 P0 |
| R-003 | Broadcasting private channels always return 403 | 5 | 4 | 20 | 🔴 P1 |
| R-004 | Waiting list promotion sends no notification | 5 | 4 | 20 | 🔴 P1 |
| R-005 | Payment confirmation sends no receipt | 5 | 4 | 20 | 🔴 P1 |
| R-006 | No-show workflow entirely absent | 5 | 3 | 15 | 🟠 P1 |
| R-007 | Queue worker required for all notifications | 4 | 4 | 16 | 🟠 P1 |
| R-008 | Restaurant managers excluded from all operations | 4 | 4 | 16 | 🟠 P1 |
| R-009 | QR code generation for tables has no authorization | 3 | 3 | 9 | 🟠 P2 |
| R-010 | Payment initiation allows cross-user order payment | 2 | 3 | 6 | 🟡 P2 |
| R-011 | Reservation update fires no notification | 5 | 2 | 10 | 🟡 P2 |
| R-012 | `JSON_PRESERVE_ZERO_FRACTION` float inconsistency | 2 | 3 | 6 | 🟡 P2 |
| R-013 | `ReservationService::update` has no status guard in service layer | 2 | 2 | 4 | 🟡 P3 |
| R-014 | Octane compatibility — auth guard not reset per request | 1 | 4 | 4 | 🟡 P3 |
| R-015 | `TableStatusChanged` broadcasts on public channel | 2 | 2 | 4 | 🟡 P3 |

---

## Detailed Risk Entries

---

### R-001 — Order Transition Non-Functional for Non-Super-Admins

**Priority:** 🔴 P0 — Blocks beta  
**Likelihood:** 5/5 — Will manifest on first real order  
**Impact:** 5/5 — Core operational workflow broken  

**Description:**  
`OrderController::transition()` calls `$this->authorize('update', $order->restaurant)`. `OrderPolicy` has no `update()` method. Laravel's `Gate` finds no matching policy method, skips `Gate::before()` only for super-admin, and returns `DENY` (403) for all other users including restaurant owners. Restaurant owners and managers cannot confirm, prepare, or complete any order through the API.

**Affected Endpoint:** `POST /api/v1/orders/{order}/transition`  
**Affected Users:** All restaurant owners, managers, kitchen staff  

**Fix Required:**  
Add `update()` method to `OrderPolicy` that returns `true` for restaurant owner/manager. OR change `authorize('update', $order->restaurant)` to `authorize('update', $order)` and add a proper `update` method to `OrderPolicy`.

**Verification:**  
`OrderPolicy` currently has only `view()` and `cancel()`. Confirmed by reflection check.

---

### R-002 — Payment Refund Endpoint Unguarded

**Priority:** 🔴 P0 — Security vulnerability  
**Likelihood:** 4/5 — Any malicious authenticated user can exploit  
**Impact:** 5/5 — Financial data integrity, potential fraudulent refunds  

**Description:**  
`POST /api/v1/payments/{payment}/refund` has no authorization check beyond `auth:sanctum`. Any authenticated user (customer, competitor's employee with an account) can call this endpoint with any payment ID. The `$payment` model is loaded via route model binding without ownership verification. A customer could refund their own paid orders, or refund payments belonging to other customers.

**Affected Endpoint:** `POST /api/v1/payments/{payment}/refund`  
**Affected Users:** All authenticated users (attackers)  

**Fix Required:**  
Add: `$this->authorize('refund', $payment)` and implement a `PaymentPolicy::refund()` that restricts to `super-admin` or the restaurant owner/manager of the associated order.

---

### R-003 — Broadcasting Private Channels Always Return 403

**Priority:** 🔴 P1  
**Likelihood:** 5/5 — Will happen on every private channel subscription attempt  
**Impact:** 4/5 — All realtime reservation and user notifications are non-functional  

**Description:**  
Two structural omissions prevent private channel broadcasting from working:

1. `bootstrap/app.php` calls `withRouting()` without the `channels:` parameter. `routes/channels.php` is never `require`'d. The `Broadcast::channel()` callbacks (which authorize `user.{id}` and `restaurant.{restaurantId}` channels) are never registered.

2. The `POST /broadcasting/auth` route is not registered. Confirmed by route enumeration — the route does not appear in the application route table. Without this route, Laravel Echo/Pusher clients cannot obtain channel authentication tokens.

**Evidence:** Running `php artisan route:list | grep broadcast` returns no results.  

**Fix Required:**  
In `bootstrap/app.php`, add `channels:` parameter to `withRouting()`:
```php
->withRouting(
    api: __DIR__ . '/../routes/api.php',
    channels: __DIR__ . '/../routes/channels.php',  // ADD THIS
    ...
)
```
This calls `withBroadcasting()` internally, which both `require`'s `channels.php` and registers `POST /broadcasting/auth`.

---

### R-004 — Waiting List Promotion Sends No Notification

**Priority:** 🔴 P1  
**Likelihood:** 5/5 — Happens on every `promoteNext()` call  
**Impact:** 4/5 — Feature is operationally useless; customers never know a table is available  

**Description:**  
`WaitingListService::promoteNext()` updates the entry status to `'notified'` and sets `notified_at = now()`, then has:
```php
// TODO: dispatch notification to customer
```
No notification class, event, or listener exists for waiting list promotion. A customer's status changes to "notified" silently. They receive no email, no database notification, and no push notification. The entire value proposition of the waiting list (alerting customers when a table is available) is absent.

**Fix Required:**  
Create `WaitingListPromotedNotification` (mail + database), dispatch it in `promoteNext()`.

---

### R-005 — Payment Confirmation Sends No Receipt

**Priority:** 🔴 P1  
**Likelihood:** 5/5 — Every successful payment  
**Impact:** 4/5 — Customer UX failure; regulatory concern in some jurisdictions  

**Description:**  
`PaymentService::confirm()` contains:
```php
// TODO: dispatch notification to customer
```
No notification, event, or listener exists for payment confirmation. After a successful payment webhook, the customer receives no receipt email, no database notification, and no in-app alert.

**Fix Required:**  
Create `PaymentConfirmedNotification` (mail + database) and dispatch it in `PaymentService::confirm()`. The invoice is already generated by the service — it should be attached or referenced in the notification.

---

### R-006 — No-Show Workflow Entirely Absent

**Priority:** 🟠 P1 (classified as P2 in beta report — misclassified)  
**Likelihood:** 5/5 — Will occur from day one of operation  
**Impact:** 3/5 — Operational accuracy, customer trust management  

**Description:**  
`RoadToProduction.md` classifies no-show handling as P1. The `P1_BetaReadinessReport.md` reclassified it as P2. The source document is authoritative.

No implementation exists:
- `ReservationStatus` enum has no `NO_SHOW` case
- No migration to add `no_show` to the DB enum
- No `markNoShow()` service method
- No `POST /reservations/{id}/no-show` route
- No scheduled command to auto-detect no-shows
- No analytics integration

A confirmed reservation where the customer never arrives has no lifecycle path except eventual manual cancellation or the generic expire command (which only fires for PENDING status, not CONFIRMED).

**Fix Required:**  
Add `NO_SHOW` to `ReservationStatus` enum + migration, `markNoShow()` to `ReservationService`, `POST .../no-show` route, and optionally an auto-detection command.

---

### R-007 — Queue Worker Required for All Notifications

**Priority:** 🟠 P1 (operational deployment risk)  
**Likelihood:** 4/5 — Common deployment error; queue workers are often overlooked  
**Impact:** 4/5 — Silent failure; operators cannot tell notifications are not delivered  

**Description:**  
Every notification listener implements `ShouldQueue` with `$queue = 'notifications'`. This means:
- `ReservationCreatedNotification`, `ReservationConfirmedNotification`, `ReservationCancelledNotification`, `ReservationReminderNotification` are all queued
- Without a queue worker running, **zero notifications are delivered**
- No fallback to synchronous delivery exists
- No monitoring or dead-letter queue is configured

**Risk Scenario:** A new deployment where the engineer forgets to start `php artisan queue:work --queue=notifications` will result in zero customer emails from day one, with no visible error.

**Fix Required:**  
Document queue worker requirements in deployment runbook. Consider adding `QUEUE_CONNECTION=sync` as a fallback for development environments, or implement a health-check endpoint that verifies queue worker liveness.

---

### R-008 — Restaurant Managers Excluded from All Operations

**Priority:** 🟠 P1 (pre-existing, deferred but not resolved)  
**Likelihood:** 4/5 — Any restaurant with a manager role hits this immediately  
**Impact:** 4/5 — Multi-tenancy broken for mid-size restaurants  

**Description:**  
`RestaurantPolicy::update()`:
```php
return $user->hasRole(UserRole::RESTAURANT_OWNER->value)
    && $restaurant->owner_id === $user->id;
```
Managers are not included. Since `update` is the gate used for menus, halls, tables, analytics, working hours, staff, delivery zones, and subscriptions, managers are denied access to all of these. A restaurant owner who delegates management duties to a manager will find the manager cannot perform any operational task.

This was documented as `MT-013` in `MultiTenantSecurityAudit.md` and deferred. It has not been addressed in P1 remediation.

**Fix Required:**  
Extend `RestaurantPolicy::update()` to include branch-scoped managers. The `manageReservations()` method shows the pattern (check `branches()->whereHas('managers', ...)`). Apply the same pattern to `update()`.

---

### R-009 — QR Code Generation for Tables Unguarded

**Priority:** 🟠 P2  
**Likelihood:** 3/5 — Requires attacker to have an authenticated account  
**Impact:** 3/5 — Table enumeration, QR code hijacking potential  

**Description:**  
`QrCodeController::generateForTable()` has no `$this->authorize()` call. Any authenticated user (including customers with just a `customer` role) can call `POST /api/v1/qr/table/{table}` for any table in any restaurant. There is no check that the caller owns or manages the restaurant that owns the table.

---

### R-010 — Payment Initiation Allows Cross-User Order Reference

**Priority:** 🟡 P2  
**Likelihood:** 2/5 — Requires knowing another user's order ID  
**Impact:** 3/5 — Account manipulation; could delay another customer's order payment  

**Description:**  
`PaymentController::initiate()` accepts `order_id` and `reservation_id` without verifying that the authenticated user owns those records. A user could initiate a payment session against another user's order.

---

### R-011 — Reservation Update Fires No Notification

**Priority:** 🟡 P2  
**Likelihood:** 5/5 — Every reservation update  
**Impact:** 2/5 — Poor UX; customer has no confirmation the change was applied  

**Description:**  
The new `PUT/PATCH /reservations/{id}` endpoint (P1-004) does not dispatch any event. The `ReservationService::update()` method has no `event(new ReservationUpdated(...))` call. No notification class for "reservation updated" exists. Customers receive no email or in-app confirmation after modifying a booking.

---

### R-012 — `JSON_PRESERVE_ZERO_FRACTION` Float Inconsistency

**Priority:** 🟡 P2  
**Likelihood:** 2/5 — Only affects endpoints returning whole-number float values  
**Impact:** 3/5 — Client-side type errors for any consumer treating JSON number type strictly  

**Description:**  
`ApiResponse::success()` now encodes all floats with `JSON_PRESERVE_ZERO_FRACTION`. Fields normalized to integers in `PromotionController::validateCoupon()` and `DeliveryService::calculateFee()` are safe. However, no audit was performed across all other endpoints that return numeric values. Any field computed as a float that happens to be a whole number (e.g., `total_amount = 100.00`) will now be returned as `100.0` in JSON, potentially breaking clients that use strict integer comparison.

**Affected Areas to Audit:** Any response with `base_price`, `total`, `amount`, `delivery_fee`, `discount_amount`, `ticket_price` computed through arithmetic.

---

### R-013 — `ReservationService::update` No Runtime Status Guard

**Priority:** 🟡 P3  
**Likelihood:** 2/5 — Only if policy layer is changed in future  
**Impact:** 2/5 — Could allow updates to expired/cancelled reservations if policy changes  

**Description:**  
`ReservationService::update()` has the comment "Only pending or confirmed reservations may be updated" but contains no runtime status check. The enforcement relies entirely on `ReservationPolicy::update()` (which uses `canBeCancelled()`). If the policy is ever loosened (e.g., to allow staff to update any reservation), the service layer would permit modifications to expired or cancelled reservations without any guard.

**Fix Required:**  
Add `if (!in_array($reservation->status, [ReservationStatus::PENDING, ReservationStatus::CONFIRMED])) { throw ... }` at the start of `ReservationService::update()`.

---

### R-014 — Octane Compatibility: Auth Guard Not Reset Per Request

**Priority:** 🟡 P3  
**Likelihood:** 1/5 — Only if Octane is adopted  
**Impact:** 4/5 — Same auth-caching bug that appeared in tests would manifest in production  

**Description:**  
The `Auth::forgetGuards()` call added to `TestCase::call()` was required because Laravel's `RequestGuard` caches `$user` for the lifetime of the application container. In PHP-FPM, this is one request. Under Octane (long-lived processes), the same bug would occur in production: user A's token could be returned for user B's request if they hit the same worker within the same process lifecycle without the guard being reset.

No middleware or lifecycle hook currently calls `forgetGuards()` in the main application stack. This is a future risk if Octane is ever adopted.

**Fix Required (if Octane is planned):**  
Add Octane-aware guard reset middleware, or configure Octane's `flush` bindings.

---

### R-015 — `TableStatusChanged` Broadcasts on Public Channel

**Priority:** 🟡 P3  
**Likelihood:** 2/5 — Requires active broadcasting (which is currently broken per R-003)  
**Impact:** 2/5 — Competitive intelligence leak for high-visibility table status  

**Description:**  
`TableStatusChanged` broadcasts on `new Channel("hall.{$this->table->hall_id}")` (public, not private). Once broadcasting is fixed (R-003), any connected client can subscribe to any hall's table status changes — including competitors monitoring a rival restaurant's occupancy in real time.

`channels.php` defines an auth callback for `hall.{hallId}` but that callback always `return true` (all authenticated users), which is not meaningfully restrictive. The channel should be `PrivateChannel` restricted to staff of the owning restaurant.

---

## Remediation Priority Order

```
IMMEDIATE (blocks beta launch):
  R-001 — Order transition policy gap
  R-002 — Payment refund unguarded
  R-003 — Broadcasting channels not loaded
  R-004 — Waiting list promotion notification missing
  R-005 — Payment success notification missing

BEFORE FIRST PAYING CUSTOMER:
  R-006 — No-show workflow
  R-007 — Queue worker documentation + monitoring
  R-008 — Manager operational access

BETA HARDENING:
  R-009 — QR code authorization
  R-010 — Payment initiation cross-user
  R-011 — Reservation update notification
  R-012 — Float encoding audit

DEFERRED (pre-Octane or future):
  R-013 — Service layer status guard
  R-014 — Octane auth guard reset
  R-015 — Table status channel privacy
```
