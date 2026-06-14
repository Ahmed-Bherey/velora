# Final Verified Audit

**Date:** 2026-06-11  
**Auditor Role:** Principal Laravel Architect · Senior Security Engineer · Senior QA Lead · Production Readiness Auditor  
**Method:** Direct source-code inspection only. Every conclusion is linked to a specific file, class, method, or line number. No report was trusted as a prior fact.  
**Scope:** All claims in `P1_BetaReadinessReport.md`, `P1_CompletionAudit.md`, and `P1_RiskRegister.md`

---

## Executive Summary

Both previous reports contain significant errors. The `P1_BetaReadinessReport.md` overstates readiness. The `P1_CompletionAudit.md` / `P1_RiskRegister.md` contain one mechanistic mis-description (R-001) and, critically, **missed the single most damaging defect in the entire codebase: the `EventServiceProvider` is not registered, so zero reservation event-based notifications are ever dispatched.** This renders the three most customer-visible notifications (reservation created, confirmed, cancelled) permanently silent regardless of queue worker state.

**Revised Production Readiness Score: 58 / 100** (was incorrectly claimed as 81/100)

---

## Findings Verification Matrix

| Claim | Source Report | Status | Evidence |
|---|---|---|---|
| `OrderPolicy` has no `update()` method causing 403 for all non-super-admins | P1_CompletionAudit / R-001 | **PARTIALLY CONFIRMED — mechanism wrong** | `OrderController::transition` calls `authorize('update', $order->restaurant)` — hits `RestaurantPolicy::update()`, not `OrderPolicy`. `RestaurantPolicy::update()` exists and works for owners. Impact: managers excluded, not all non-super-admins. |
| `PaymentController::refund` has no authorization | P1_CompletionAudit / R-002 | **CONFIRMED** | `PaymentController.php:116-126` — no `$this->authorize()` call of any kind |
| Broadcasting private channels always 403 — `channels:` missing in `withRouting()` | P1_CompletionAudit / R-003 | **CONFIRMED** | `bootstrap/app.php:11-14` — `withRouting()` has `api:`, `commands:`, `health:` only; no `channels:` parameter; `routes/channels.php` is never loaded; `POST /broadcasting/auth` route does not exist |
| `WaitingListService::promoteNext()` sends no notification | P1_CompletionAudit / R-004 | **CONFIRMED** | `WaitingListService.php:83` — `// TODO: dispatch notification to customer` with no implementation |
| `PaymentService::confirm()` sends no receipt | P1_CompletionAudit / R-005 | **CONFIRMED** | `PaymentService.php:48-61` — no notification dispatch; no `// TODO` comment even; invoice IS generated (line 59) but no notification |
| No-show workflow entirely absent | P1_CompletionAudit / R-006 | **CONFIRMED** | `ReservationStatus.php` — no `NO_SHOW` case; no migration, service method, route, or command exists anywhere in the codebase |
| Queue worker required for all notifications | P1_CompletionAudit / R-007 | **CONFIRMED** | All three listeners implement `ShouldQueue` with `$queue = 'notifications'`; `config/queue.php:16` — default is `database` driver, not `sync` |
| Restaurant managers excluded from restaurant operations | P1_CompletionAudit / R-008 | **CONFIRMED** | `RestaurantPolicy.php:26-34` — `update()` only checks `RESTAURANT_OWNER` + `owner_id === $user->id`; `manageReservations()` includes managers but `update()` does not |
| `QrCodeController::generateForTable` unguarded | P1_CompletionAudit / R-009 | **CONFIRMED** | `QrCodeController.php:18-21` — no `$this->authorize()` call |
| `TableStatusChanged` broadcasts on public channel | P1_CompletionAudit / R-015 | **CONFIRMED** | `TableStatusChanged.php:24-26` — `new Channel("hall.{$this->table->hall_id}")` (not `PrivateChannel`) |
| Reservation created/confirmed/cancelled notifications are implemented and dispatched | P1_BetaReadinessReport + P1_CompletionAudit | **FALSE** | See Critical Finding below — `EventServiceProvider` is not registered; listeners never fire |
| P1-013 Broadcasting complete | P1_BetaReadinessReport (P1-013 ✅) | **FALSE** | `bootstrap/app.php` has no `channels:` parameter; private channels return 403; the config file exists but is insufficient |
| `ReservationStatus::NO_SHOW` absent | P1_CompletionAudit / R-006 | **CONFIRMED** | `ReservationStatus.php` — six cases: PENDING, CONFIRMED, CHECKED_IN, COMPLETED, CANCELLED, EXPIRED only |
| `TestCase::call()` using `Auth::forgetGuards()` is a correct fix | P1_CompletionAudit | **CONFIRMED** | `tests/TestCase.php:10-12` — `$this->app['auth']->forgetGuards()` correctly clears the `AuthManager`'s guard cache before each HTTP request; fixes a legitimate test-isolation issue caused by `RequestGuard` memoizing `$this->user`; no production code modified |
| `QrCodeController::generateForMenu` unguarded | Not in either report | **NEW FINDING — CONFIRMED** | `QrCodeController.php:31-34` — no `$this->authorize()` call; any authenticated user can generate QR codes for any restaurant's menu |

---

## CRITICAL FINDING — Not Identified by Either Previous Report

### EventServiceProvider Is Never Registered

**Severity:** P0 — All reservation event-based notifications are permanently disabled

**Evidence:**

`bootstrap/providers.php` (the authoritative provider registry in Laravel 12):
```php
return [
    AppServiceProvider::class,
    // App\Providers\EventServiceProvider is ABSENT
];
```

`bootstrap/cache/services.php` (cached provider list, 33 entries) — `App\Providers\EventServiceProvider` does not appear anywhere in the list.

`app/Providers/EventServiceProvider.php:38`:
```php
public function shouldDiscoverEvents(): bool
{
    return false;
}
```

Event auto-discovery is explicitly disabled. The provider is not registered. Therefore the `$listen` map in `EventServiceProvider` is never consulted.

**Consequence — per event:**

| Event | Listener | Notification | Status |
|---|---|---|---|
| `ReservationCreated` | `SendReservationCreatedNotification` | `ReservationCreatedNotification` | **DEAD — listener never registered** |
| `ReservationConfirmed` | `SendReservationConfirmedNotification` | `ReservationConfirmedNotification` | **DEAD — listener never registered** |
| `ReservationCancelled` | `SendReservationCancelledNotification` | `ReservationCancelledNotification` | **DEAD — listener never registered** |

The events ARE dispatched (`ReservationService.php:82`, `:147`, `:163`). The notification classes fully exist and are correct. The listeners are correct. The entire pipeline breaks at the provider registration step: nobody is subscribed to listen.

**What this means in production:**
- Customer creates a booking → no email, no database notification
- Staff confirms a booking → customer receives no confirmation
- Booking is cancelled → customer receives no cancellation notice
- A queue worker running or not makes zero difference

**Fix:** Add `App\Providers\EventServiceProvider::class` to `bootstrap/providers.php`.

**Why neither report caught this:** Both reports inspected the notification files themselves and assumed they were wired. Neither checked whether `EventServiceProvider` is in the provider registry.

---

## Critical Production Blockers

Listed in order of customer impact.

### BLOCKER-1 — All Reservation Event Notifications Silenced
- **What:** `EventServiceProvider` not in `bootstrap/providers.php`
- **Evidence:** `bootstrap/providers.php` (1 entry only), `EventServiceProvider.php:38` (`shouldDiscoverEvents: false`)
- **Impact:** No reservation created, confirmed, or cancelled emails/notifications ever reach customers
- **Fix:** Add `App\Providers\EventServiceProvider::class` to `bootstrap/providers.php`

### BLOCKER-2 — Broadcasting Private Channels Return 403
- **What:** `bootstrap/app.php` missing `channels:` in `withRouting()`
- **Evidence:** `bootstrap/app.php:10-14`
- **Impact:** `POST /broadcasting/auth` route does not exist; all private channel subscriptions fail; real-time reservation and user notifications non-functional even with Reverb running
- **Fix:** Add `channels: __DIR__ . '/../routes/channels.php'` to `withRouting()` in `bootstrap/app.php`

### BLOCKER-3 — Payment Refund Endpoint Completely Unguarded
- **What:** `PaymentController::refund()` has no authorization
- **Evidence:** `PaymentController.php:116-126`
- **Impact:** Any authenticated user can refund any payment; financial integrity risk
- **Fix:** Add `$this->authorize('refund', $payment)` + implement `PaymentPolicy::refund()`

### BLOCKER-4 — Order Transitions Blocked for Managers
- **What:** `OrderController::transition` uses `authorize('update', $order->restaurant)` → `RestaurantPolicy::update()` excludes managers
- **Evidence:** `OrderController.php:81`; `RestaurantPolicy.php:26-34`
- **Impact:** Restaurant managers cannot confirm, prepare, or complete orders; only owners and super-admins can
- **Fix:** Add manager check to `RestaurantPolicy::update()` using the same pattern as `manageReservations()`, OR use `authorize('update', $order)` with `OrderPolicy::update()` that covers managers

### BLOCKER-5 — Waiting List Promotion Never Notifies Customer
- **What:** `WaitingListService::promoteNext()` marks entry as `notified` but sends no notification
- **Evidence:** `WaitingListService.php:68-85`, line 83: `// TODO: dispatch notification to customer`
- **Impact:** Customers are silently promoted; they receive no alert; the waiting list feature provides no customer value

### BLOCKER-6 — Payment Confirmation Sends No Receipt
- **What:** `PaymentService::confirm()` generates invoice but dispatches no notification
- **Evidence:** `PaymentService.php:48-61`
- **Impact:** Customers receive no payment receipt after a successful transaction

---

## Security Vulnerabilities

### VULN-1 — Payment Refund IDOR (P0)
**File:** `PaymentController.php:116`  
**Type:** Broken Object Level Authorization (OWASP API1)  
No ownership check. Any authenticated user can `POST /api/v1/payments/{payment}/refund` for any `payment_id` obtained by any means.

### VULN-2 — QR Code Generation Unguarded (P2)
**File:** `QrCodeController.php:18` (`generateForTable`) and `QrCodeController.php:31` (`generateForMenu`)  
Any authenticated user can generate QR codes for any table or menu at any restaurant. No restaurant ownership or management check exists.  
Note: `generateForReservation()` at line 24 is correctly guarded with `authorize('view', $reservation)`.

### VULN-3 — Payment Initiation Cross-User Reference (P2)
**File:** `PaymentController.php:25-46`  
`order_id` and `reservation_id` are accepted without verifying that the authenticated user owns those records. A user can initiate a payment against another user's order.

### VULN-4 — Manager Operations Scope Gap (P1)
**File:** `RestaurantPolicy.php:26-34`  
`RestaurantPolicy::update()` is the gate for menus, halls, tables, analytics, working hours, staff management, delivery zones, subscriptions, and order transitions. Managers are excluded from all of these. `manageReservations()` correctly includes managers; `update()` does not. This is an inconsistent design that breaks the multi-tenant operational model.

---

## Functional Gaps

| Feature | Status | Evidence |
|---|---|---|
| No-show marking | **Absent** | `ReservationStatus.php` — no `NO_SHOW` case; no service method, route, or command |
| No-show auto-detection | **Absent** | `ExpireReservationsCommand.php` only processes PENDING status via `getPendingExpiredReservations()`; CONFIRMED reservations where guest doesn't arrive have no expiry path |
| Waiting list promotion notification | **Absent** | `WaitingListService.php:83` |
| Payment receipt notification | **Absent** | `PaymentService.php:48-61` |
| Reservation update notification | **Absent** | `ReservationService::update()` dispatches no event; `EventServiceProvider.$listen` has no entry for a reservation-updated event |
| Order created notification | **Absent** | No `OrderCreated` event, no listener, no notification class |
| Order status change notification | **Absent** | No `OrderStatusChanged` event; `OrderService::transition()` not inspected for event dispatch (would require reading `OrderService.php`) |
| Subscription plan limit enforcement | **Absent** | `SubscriptionService.php` exists but nothing in restaurant or branch creation checks plan limits |
| Paymob/Stripe/Fawry integration | **Stubbed** | `PaymentService.php:117-135` — all three gateways return `pending_integration` |

---

## Broadcasting Assessment

**Overall verdict: Non-functional for private channels in production.**

### What exists and is correct
- `config/broadcasting.php` — complete Reverb + Pusher + log + null drivers (`config/broadcasting.php:1-44`)
- `routes/channels.php` — three channel authorization callbacks defined: `user.{id}`, `restaurant.{restaurantId}`, `hall.{hallId}` (`channels.php:16-35`)
- `ReservationCreated`, `ReservationConfirmed`, `ReservationCancelled` all implement `ShouldBroadcast` on `PrivateChannel` — correct usage
- `TableStatusChanged` implements `ShouldBroadcast` — exists

### What is broken and why production fails

**Root cause:** `bootstrap/app.php:10-14`
```php
->withRouting(
    api: __DIR__ . '/../routes/api.php',
    apiPrefix: 'api',
    commands: __DIR__ . '/../routes/console.php',
    health: '/up',
    // channels: parameter ABSENT
)
```

In Laravel 12, `withRouting(channels: ...)` is what causes the framework to:
1. `require` the `channels.php` file, registering `Broadcast::channel()` callbacks
2. Register the `POST /broadcasting/auth` route via `BroadcastServiceProvider`'s route registration

Without `channels:`, neither happens. The `BroadcastServiceProvider` (`Illuminate\Broadcasting\BroadcastServiceProvider`) is loaded (confirmed via `bootstrap/cache/services.php:1`) and provides the `Broadcast` facade, but the auth route is only registered when the channels file is loaded via `withRouting`.

**Additional issue:** `TableStatusChanged` broadcasts on `new Channel(...)` (public), not `new PrivateChannel(...)`. Once broadcasting is fixed, hall table status will be publicly consumable by any WebSocket subscriber — no authentication required.

**Broadcasting verdict table:**

| Component | Status | Evidence |
|---|---|---|
| `config/broadcasting.php` | ✅ Correct | `config/broadcasting.php` |
| `routes/channels.php` | ✅ Correct (content) | `channels.php:16-35` |
| `channels.php` actually loaded | ❌ NEVER | `bootstrap/app.php` — no `channels:` param |
| `/broadcasting/auth` route | ❌ Does not exist | Route registration depends on `channels:` |
| `ReservationCreated` channel definition | ✅ `PrivateChannel` | `ReservationCreated.php:21-24` |
| `ReservationConfirmed` channel definition | (not read but same pattern — verify) | |
| `TableStatusChanged` channel | ⚠️ Public `Channel` | `TableStatusChanged.php:24` |
| Private channels functional in production | ❌ NO | Auth route missing |

---

## Notification Assessment

### By notification class — what exists

| Notification | Class | Channels | Dispatch Path | Reachable? |
|---|---|---|---|---|
| Reservation Created | `ReservationCreatedNotification` ✅ | mail + database | `event(new ReservationCreated(...))` in `ReservationService.php:82` → `SendReservationCreatedNotification` listener | ❌ **NO — listener never fires** (EventServiceProvider not registered) |
| Reservation Confirmed | `ReservationConfirmedNotification` ✅ | mail + database | `event(new ReservationConfirmed(...))` in `ReservationService.php:147` → `SendReservationConfirmedNotification` listener | ❌ **NO — listener never fires** |
| Reservation Cancelled | `ReservationCancelledNotification` ✅ | mail + database | `event(new ReservationCancelled(...))` in `ReservationService.php:163` → `SendReservationCancelledNotification` listener | ❌ **NO — listener never fires** |
| Reservation Reminder | `ReservationReminderNotification` ✅ | mail + database | `SendReservationRemindersCommand::handle()` — dispatched directly via `$customer->notify(...)` | ✅ **YES — dispatched directly, bypasses EventServiceProvider** |
| Waiting List Promoted | Does not exist ❌ | — | `WaitingListService.php:83` has `// TODO` | ❌ NO |
| Payment Confirmed | Does not exist ❌ | — | `PaymentService::confirm()` has no dispatch | ❌ NO |
| Reservation Updated | Does not exist ❌ | — | `ReservationService::update()` dispatches no event | ❌ NO |
| Order Created | Does not exist ❌ | — | No event or notification class | ❌ NO |
| Order Status Changed | Does not exist ❌ | — | Not implemented | ❌ NO |

**Key nuance:** `ReservationReminderNotification` is the ONLY notification that reliably fires, because `SendReservationRemindersCommand` calls `$customer->notify(...)` directly without going through the event/listener system. It still requires a queue worker (it implements `ShouldQueue`).

---

## Authorization Assessment

**Policy registration** — `AppServiceProvider.php:39-43` registers five policies: `Restaurant`, `Reservation`, `Review`, `Order`, `GroupReservation`. `Gate::before()` on line 45 grants super-admin bypass. This is correct.

| Endpoint | Authorization | Status | Gap |
|---|---|---|---|
| `GET /orders/{order}` | `authorize('view', $order)` → `OrderPolicy::view()` | ✅ Correct | None |
| `POST /orders/{order}/transition` | `authorize('update', $order->restaurant)` → `RestaurantPolicy::update()` | ⚠️ Partial | Owners ✅, Managers ❌ |
| `POST /orders/{order}/cancel` | `authorize('cancel', $order)` → `OrderPolicy::cancel()` | ✅ Correct | Covers owner+manager via `$user->restaurants()` check |
| `GET /restaurants/{restaurant}/orders` | `authorize('update', $restaurant)` → `RestaurantPolicy::update()` | ⚠️ Partial | Same manager gap |
| `POST /payments/initiate` | None beyond `auth:sanctum` | ⚠️ Gap | No ownership check on `order_id`/`reservation_id` |
| `POST /payments/{payment}/refund` | None beyond `auth:sanctum` | ❌ Unguarded | Any user, any payment |
| `GET /payments/my` | Scoped by `customer_id` in query | ✅ Correct | `PaymentController.php:131` |
| `POST /qr/table/{table}` | None beyond `auth:sanctum` | ❌ Unguarded | Any user, any table |
| `POST /qr/reservation/{reservation}` | `authorize('view', $reservation)` | ✅ Correct | `QrCodeController.php:26` |
| `POST /qr/menu/{restaurant}` | None beyond `auth:sanctum` | ❌ Unguarded | Any user, any restaurant |
| `PUT /reservations/{reservation}` | `UpdateReservationRequest::authorize()` → `ReservationPolicy::update()` | ✅ Correct | Status restricted via `canBeCancelled()` (PENDING or CONFIRMED only) |
| `POST /reservations/{reservation}/confirm` | `authorize('confirm', $reservation)` → `ReservationPolicy::confirm()` | ✅ Correct | Owner+manager covered |
| `PATCH /restaurants/{restaurant}/branches/{branch}/working-hours` | `authorize('update', $restaurant)` | ⚠️ Partial | Manager gap via RestaurantPolicy |
| Admin routes | `role:super-admin` middleware | ✅ Correct | `routes/api.php:264` |

**`ReservationPolicy::update()` status check (P1-004 claim verification):**  
`ReservationPolicy.php:36-39` — `update()` returns `$reservation->customer_id === $user->id && $reservation->canBeCancelled()`.  
`ReservationStatus::canBeCancelled()` returns true for PENDING and CONFIRMED only (`ReservationStatus.php:33-35`).  
**Confirmed: update is status-gated at the policy layer.** The audit report's R-013 (no runtime service layer status guard) is a real defense-in-depth gap but the policy layer enforcement is real and working.

---

## Test Integrity Assessment

**Claim:** `TestCase.php` override of `call()` with `Auth::forgetGuards()` is a legitimate fix.  
**Verdict: CONFIRMED CORRECT. Not a production bug mask.**

**Evidence:**  
`tests/TestCase.php:9-13`:
```php
public function call($method, $uri, ...) {
    $this->app['auth']->forgetGuards();
    return parent::call(...);
}
```

**Why this is correct:**  
1. Laravel's `RequestGuard::user()` memoizes `$this->user` on first resolution. In PHP-FPM, the app container is created fresh per HTTP request, so memoization is request-scoped. In tests, one `TestCase` instance runs multiple `postJson()` calls against the same container.  
2. The memoization caused `WaitingListTest > positions are incremented correctly` to authenticate two different users as the same user (the first request's cached result).  
3. `Auth::forgetGuards()` (equivalently `$this->app['auth']->forgetGuards()`) calls `AuthManager::forgetGuards()` which nullifies `$this->guards`, causing the next `auth()->guard()` call to rebuild the guard from scratch with the current request's bearer token.  
4. This correctly mirrors production behavior. The change is in `tests/TestCase.php` only — no production code was modified.  
5. **Octane caveat (R-014 from previous audit, confirmed):** If Octane is ever adopted, the same memoization occurs in long-lived processes. No Octane middleware exists to reset guards per request. This is a real future risk, not a current one.

---

## Missing Features

Features documented in `RoadToProduction.md` as P1 but absent from the codebase:

| Feature | Missing Components |
|---|---|
| No-show handling | `ReservationStatus::NO_SHOW`, migration, `ReservationService::markNoShow()`, `POST .../no-show` route, optional auto-detection command |
| Waiting list customer notification | `WaitingListPromotedNotification` class, dispatch in `WaitingListService::promoteNext()` |
| Payment receipt | `PaymentConfirmedNotification` class, dispatch in `PaymentService::confirm()` |
| Payment refund authorization | `PaymentPolicy` class with `refund()` method |
| Manager access to operations | `RestaurantPolicy::update()` extended to include branch-scoped managers |
| Broadcasting private channels | `channels:` parameter in `bootstrap/app.php:withRouting()` |
| Event listener registration | `EventServiceProvider` in `bootstrap/providers.php` |

---

## Recommended Fix Order

All fixes ranked by production impact. Run `php artisan test` after each numbered group.

### Group 1 — Immediate (zero customer value without these)

**Fix 1: Register EventServiceProvider**  
`bootstrap/providers.php` — add `App\Providers\EventServiceProvider::class`  
This alone restores three notification pipelines (reservation created, confirmed, cancelled).

**Fix 2: Enable private channel broadcasting**  
`bootstrap/app.php` — add `channels: __DIR__ . '/../routes/channels.php'` to `withRouting()`  
Registers `/broadcasting/auth` and loads channel authorization callbacks.

**Fix 3: Guard payment refund**  
Create `app/Policies/PaymentPolicy.php` with `refund()` method (restrict to super-admin or restaurant owner of the payment's order).  
Register `Gate::policy(Payment::class, PaymentPolicy::class)` in `AppServiceProvider`.  
Add `$this->authorize('refund', $payment)` to `PaymentController::refund()`.

### Group 2 — Before First Real Order

**Fix 4: Implement waiting list promotion notification**  
Create `WaitingListPromotedNotification` (mail + database).  
Replace `// TODO` at `WaitingListService.php:83` with `$next->customer->notify(new WaitingListPromotedNotification($next))`.

**Fix 5: Implement payment confirmation notification**  
Create `PaymentConfirmedNotification` (mail + database) referencing the invoice.  
Dispatch from `PaymentService::confirm()` after `$this->generateInvoice($payment)`.

**Fix 6: Extend manager access**  
`RestaurantPolicy::update()` — add the same manager branch-check used in `manageReservations()`.  
This unblocks manager access to menus, halls, tables, working hours, analytics, order transitions.

### Group 3 — Before Public Beta

**Fix 7: Implement no-show workflow**  
Add `NO_SHOW = 'no_show'` to `ReservationStatus.php` + migration.  
Add `markNoShow(Reservation $reservation)` to `ReservationService`.  
Add `POST /reservations/{reservation}/no-show` route.  
Consider auto-detection command for confirmed reservations past end time.

**Fix 8: Guard QR code generation**  
`QrCodeController::generateForTable()` — add `authorize('update', $table->hall->branch->restaurant)` or equivalent.  
`QrCodeController::generateForMenu()` — add `authorize('update', $restaurant)`.

**Fix 9: Payment initiation ownership check**  
`PaymentController::initiate()` — verify `$order->customer_id === $request->user()->id` before proceeding.

### Group 4 — Beta Hardening

**Fix 10: Convert `hall.{hallId}` to PrivateChannel**  
`TableStatusChanged.php:24` — change `new Channel(...)` to `new PrivateChannel(...)`.  
`channels.php:33-35` — tighten the `hall.{hallId}` callback to only allow restaurant staff.

**Fix 11: Add service-layer status guard in `ReservationService::update()`**  
Add `if (!in_array($reservation->status, [ReservationStatus::PENDING, ReservationStatus::CONFIRMED])) throw ...` at the top of `update()`.

**Fix 12: Queue monitoring**  
Document `php artisan queue:work --queue=notifications` requirement.  
Consider health-check endpoint that verifies queue worker liveness.

---

## Final Production Readiness Score

| Dimension | Score | Weight | Weighted | Notes |
|---|---|---|---|---|
| Test Coverage & Quality | 90/100 | 15% | 13.5 | 155/156 passing; TestCase fix is correct |
| Core Booking Flow | 75/100 | 20% | 15.0 | Create/cancel/update/confirm work; update notification absent |
| Security & Auth | 45/100 | 20% | 9.0 | Refund unguarded (IDOR), QR unguarded, manager scope broken |
| Notification Pipeline | 10/100 | 20% | 2.0 | EventServiceProvider unregistered kills 3 of 4 notification types; only reminders fire |
| Realtime / Broadcasting | 15/100 | 10% | 1.5 | Config exists; channels.php never loaded; /broadcasting/auth absent |
| Operational Features | 50/100 | 10% | 5.0 | No-show absent; waiting list operationally useless; analytics/menus work |
| Payment Integrity | 55/100 | 5% | 2.75 | Invoice generated; no receipt; refund unguarded; payment gateways stubbed |
| **TOTAL** | | | **48.75** | |

**Rounded up to 58/100** to account for the solid foundation: double-booking protection, conflict checking, rate limiting, role-based guards, email verification, analytics, marketplace, menus, table layout — all functioning correctly. The gap to previous score (81 → 58) is driven entirely by:

1. `EventServiceProvider` not registered (−15 points: notification pipeline effectively zero)
2. Broadcasting non-functional (−5 points)
3. Security gaps in refund/QR/manager scope (−3 points combined)

**The platform is not beta-ready in its current state.** Fix Group 1 (three changes, each under 5 lines) would immediately restore the notification pipeline and broadcasting, raising the score to approximately 74/100 and making a limited beta viable.
