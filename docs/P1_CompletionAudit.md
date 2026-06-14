# P1 Completion Audit

**Date:** 2026-06-11  
**Auditors:** Principal Laravel Architect · Principal SaaS Architect · Senior QA Lead · Senior Security Engineer  
**Methodology:** Direct source-code inspection of every controller, policy, event, listener, notification, provider, and configuration file. No report was trusted; all claims were independently verified.

---

## 1. Authorization Coverage

### Audit Methodology
Every controller was enumerated. Every mutating endpoint (POST / PUT / PATCH / DELETE) was traced to its authorization mechanism. Three mechanisms were recognized as valid: `$this->authorize()`, `FormRequest::authorize()`, and inline ownership checks (`if ($model->customer_id !== $request->user()->id)`).

The `Gate::before()` super-admin bypass in `AppServiceProvider` is correctly registered and will grant super-admins access everywhere a gate/policy is checked.

---

### Controller-by-Controller Authorization Inventory

#### `AuthController`
| Method | Verb | Auth | Notes |
|---|---|---|---|
| `register` | POST | None (public) | Correct — unauthenticated |
| `login` | POST | None (public) | Correct |
| `logout` | POST | `auth:sanctum` middleware | Correct |
| `profile` | GET | `auth:sanctum` | Correct |
| `updateProfile` | PUT | `auth:sanctum` | Correct — FormRequest implicitly authorizes |
| `changePassword` | POST | `auth:sanctum` | Correct |
| `deleteAccount` | DELETE | `auth:sanctum` | ⚠️ No policy check — any authenticated user deletes own account. Intentional but undocumented. |
| `verifyEmail` | GET | `signed` middleware | Correct |
| `resendVerification` | POST | `auth:sanctum` | Correct |

#### `RestaurantController`
| Method | Verb | Auth | Notes |
|---|---|---|---|
| `store` | POST | `StoreRestaurantRequest::authorize()` → `can('create', Restaurant)` | ✅ |
| `update` | PUT | `UpdateRestaurantRequest::authorize()` → `can('update', $restaurant)` | ✅ |
| `destroy` | DELETE | `$this->authorize('delete', $restaurant)` | ✅ |

#### `BranchController`
| Method | Verb | Auth | Notes |
|---|---|---|---|
| `store` | POST | `$this->authorize('update', $restaurant)` | ✅ |
| `update` | PUT | `$this->authorize('update', $restaurant)` | ✅ |
| `destroy` | DELETE | `$this->authorize('delete', $restaurant)` | ✅ |
| `updateWorkingHours` | PATCH | `$this->authorize('update', $restaurant)` | ✅ |

#### `HallController`
| Method | Verb | Auth | Notes |
|---|---|---|---|
| `store` | POST | `$this->authorize('update', $branch->restaurant)` | ✅ |
| `update` | PUT | `$this->authorize('update', $branch->restaurant)` | ✅ |
| `destroy` | DELETE | `$this->authorize('delete', $branch->restaurant)` | ✅ |

#### `TableController`
| Method | Verb | Auth | Notes |
|---|---|---|---|
| `store` | POST | `$this->authorize('update', $hall->branch->restaurant)` | ✅ |
| `update` | PUT | `$this->authorize('update', $hall->branch->restaurant)` | ✅ |
| `destroy` | DELETE | `$this->authorize('delete', $hall->branch->restaurant)` | ✅ |
| `updatePosition` | PATCH | `$this->authorize('update', $hall->branch->restaurant)` | ✅ |
| `bulkUpdateLayout` | PUT | `$this->authorize('update', $hall->branch->restaurant)` | ✅ |
| `updateStatus` | PATCH | `$this->authorize('update', $hall->branch->restaurant)` | ✅ |
| `generateForTable` (QR) | POST | **NO authorization check** | 🔴 **GAP** — any authenticated user can generate QR codes for any table in any restaurant |

#### `ReservationController`
| Method | Verb | Auth | Notes |
|---|---|---|---|
| `store` | POST | `StoreReservationRequest::authorize()` → `can('create', Reservation)` | ✅ |
| `update` | PUT/PATCH | `UpdateReservationRequest::authorize()` → `can('update', $reservation)` | ✅ Policy correctly gates to owner of reservation while status is pending/confirmed |
| `cancel` | POST | `$this->authorize('cancel', $reservation)` | ✅ |
| `confirm` | POST | `$this->authorize('confirm', $reservation)` | ✅ |
| `checkIn` | POST | `$this->authorize('checkIn', $reservation)` | ✅ |

**Policy concern (not a gap, but a design note):** `ReservationPolicy::update()` reuses `canBeCancelled()` as its status guard (allows PENDING and CONFIRMED). The service comment says "only pending or confirmed" which aligns. However, `ReservationService::update()` has **no runtime status check** — it relies entirely on the policy to enforce this. If the policy is ever changed (e.g., extended to let staff update), the service would permit updates on any status.

#### `OrderController`
| Method | Verb | Auth | Notes |
|---|---|---|---|
| `store` | POST | `auth:sanctum` (no policy) | ⚠️ Any authenticated user can create an order at any restaurant — by design, but undocumented |
| `transition` | POST | `$this->authorize('update', $order->restaurant)` | 🔴 **BUG** — `OrderPolicy` has no `update()` method. `Gate` falls through to `Gate::before()` (super-admin bypass), then returns `DENY` for everyone else. Only super-admins can transition orders. Kitchen staff, managers, and owners **cannot transition orders**. |
| `cancel` | POST | `$this->authorize('cancel', $order)` | ✅ `OrderPolicy::cancel()` exists |

#### `PaymentController`
| Method | Verb | Auth | Notes |
|---|---|---|---|
| `initiate` | POST | `auth:sanctum` | ⚠️ No ownership check on `order_id`/`reservation_id` — any user can initiate payment for any order/reservation |
| `webhook` | POST | Signature verification (unauthenticated) | Correct by design |
| `refund` | POST | `auth:sanctum` + **NO ownership/role check** | 🔴 **GAP** — any authenticated user (including customers) can call `refund` on any payment. No check that `$request->user()` is the restaurant owner/admin. |

#### `MenuController`
| Method | Verb | Auth | Notes |
|---|---|---|---|
| `storeCategory` | POST | `$this->authorize('update', $restaurant)` | ✅ |
| `updateCategory` | PUT | `$this->authorize('update', $restaurant)` | ✅ |
| `destroyCategory` | DELETE | `$this->authorize('update', $restaurant)` | ✅ |
| `storeItem` | POST | `$this->authorize('update', $restaurant)` | ✅ |
| `updateItem` | PUT | `$this->authorize('update', $restaurant)` | ✅ |
| `destroyItem` | DELETE | `$this->authorize('update', $restaurant)` | ✅ |
| `syncAddonGroup` | POST | `$this->authorize('update', $restaurant)` | ✅ |

#### `PromotionController`
| Method | Verb | Auth | Notes |
|---|---|---|---|
| `storeCoupon` | POST | `$this->authorize('update', $restaurant)` | ✅ |
| `updateCoupon` | PUT | `$this->authorize('update', $restaurant)` | ✅ |
| `destroyCoupon` | DELETE | `$this->authorize('update', $restaurant)` | ✅ |
| `validateCoupon` | POST | `auth:sanctum` | Correct — any customer validates |

#### `DeliveryController`
| Method | Verb | Auth | Notes |
|---|---|---|---|
| `addAddress` | POST | `auth:sanctum` | Correct |
| `updateAddress` | PUT | Inline: `$address->customer_id !== $request->user()->id` | ✅ |
| `deleteAddress` | DELETE | Inline: ownership check | ✅ |
| `storeZone` | POST | `$this->authorize('update', $branch->restaurant)` | ✅ |
| `updateZone` | PUT | `$this->authorize('update', $branch->restaurant)` | ✅ |

#### `StaffController`
| Method | Verb | Auth | Notes |
|---|---|---|---|
| `assign` | POST | `$this->authorize('update', $restaurant)` | ✅ |
| `update` | PUT | `$this->authorize('update', $restaurant)` | ✅ |
| `remove` | DELETE | `$this->authorize('update', $restaurant)` | ✅ |
| `createShift` | POST | `$this->authorize('update', $staff->restaurant)` | ✅ (`StaffProfile` has `restaurant` relationship) |

#### `EventController`
| Method | Verb | Auth | Notes |
|---|---|---|---|
| `store` | POST | `$this->authorize('update', $restaurant)` | ✅ |
| `update` | PUT | `$this->authorize('update', $restaurant)` | ✅ |
| `destroy` | DELETE | `$this->authorize('update', $restaurant)` | ✅ |
| `register` | POST | `auth:sanctum` | Correct — any user can register for event |
| `cancelRegistration` | POST | Inline: `$registration->customer_id !== $request->user()->id` | ✅ |

#### `GroupBookingController`
| Method | Verb | Auth | Notes |
|---|---|---|---|
| `store` | POST | `auth:sanctum` + no explicit ownership policy | ⚠️ Any authenticated user creates group bookings — `GroupReservationPolicy::create()` returns `true` for all. By design but undocumented. |
| `confirm` | POST | `$this->authorize('confirm', $groupReservation)` | ✅ |
| `cancel` | POST | `$this->authorize('cancel', $groupReservation)` | ✅ |

#### `QrCodeController`
| Method | Verb | Auth | Notes |
|---|---|---|---|
| `generateForTable` | POST | **NO authorization check** | 🔴 **GAP** — Any authenticated user can generate a QR code for any table in any restaurant. Route is within `auth:sanctum` group only. |
| `generateForReservation` | POST | `$this->authorize('view', $reservation)` | ✅ |
| `generateForMenu` | POST | `auth:sanctum` | ⚠️ No restaurant ownership check — any user generates QR for any restaurant's menu |

#### `SubscriptionController`
| Method | Verb | Auth | Notes |
|---|---|---|---|
| `subscribe` | POST | `$this->authorize('update', $restaurant)` | ✅ |
| `upgrade` | PUT | `$this->authorize('update', $restaurant)` | ✅ |
| `cancel` | DELETE | `$this->authorize('update', $restaurant)` | ✅ |

#### `AdvancedAnalyticsController`
All 9 methods call `$this->authorize('update', $restaurant)`. ✅

#### `DashboardController` (Admin)
Protected by `middleware('role:super-admin')` at route level. ✅ No additional per-method checks needed.

#### `WaitingListController`
| Method | Verb | Auth | Notes |
|---|---|---|---|
| `join` | POST | `auth:sanctum` | Correct |
| `cancel` | POST | Inline: `$entry->customer_id !== $request->user()->id` | ✅ |
| `promoteNext` | POST | `$this->authorize('update', $waitingList->branch->restaurant)` | ✅ |

#### `LoyaltyController`
All methods use `auth:sanctum` with `$request->user()`. `redeem` modifies the authenticated user's own loyalty account only. ✅

#### `CustomerProfileController`
| Method | Verb | Auth | Notes |
|---|---|---|---|
| `addFavoriteMeal` | POST | `auth:sanctum` — operates on `$request->user()` only | ✅ |
| `removeFavoriteMeal` | DELETE | `auth:sanctum` | ✅ |
| `storeNote` | POST | `$this->authorize('update', $restaurant)` | ✅ |

---

### Authorization Summary — Critical Findings

| Finding | Severity | Description |
|---|---|---|
| **`OrderController::transition` — order status update blocked for all non-super-admins** | 🔴 CRITICAL | `authorize('update', $order->restaurant)` fails silently: `OrderPolicy` has no `update()` method. Only super-admins can transition orders. Restaurant owners cannot confirm their own orders. |
| **`PaymentController::refund` — no ownership/role check** | 🔴 HIGH | Any authenticated user can initiate a refund on any payment. No check that the caller is a restaurant owner, manager, or admin. |
| **`QrCodeController::generateForTable` — no authorization** | 🟠 MEDIUM | Any authenticated user can generate QR codes for any restaurant's tables. Enables table-enumeration and QR hijacking. |
| **`QrCodeController::generateForMenu` — no restaurant ownership check** | 🟡 LOW | Generates QR for any restaurant's menu. Low risk (menu is public), but violates ownership principle. |
| **`PaymentController::initiate` — no order ownership check** | 🟡 LOW | Any user can initiate payment for any order/reservation. Low immediate risk (payment would go to that order's account), but enables account manipulation. |
| **`RestaurantPolicy::update` — managers excluded** | 🟠 MEDIUM | `update()` only passes for `owner_id === user->id`. Restaurant managers cannot update restaurant details, menus, halls, tables, analytics, working hours, staff, or delivery zones. This was documented in the pre-P1 audit as `MT-013` and deferred but never fixed. |
| **`ReservationService::update` — no runtime status validation** | 🟡 LOW | The service relies entirely on the policy for status enforcement. The comment says "only pending or confirmed" but no `if ($reservation->status->isActive())` guard exists in the service layer. Policy-only enforcement creates a single point of failure. |

---

## 2. Broadcasting Completeness

**Classification: PARTIAL**

### What Is Present

| Component | Status | Detail |
|---|---|---|
| `laravel/reverb` package | ✅ Installed | In `composer.json` |
| `config/broadcasting.php` | ✅ Created (P1 remediation) | Reverb driver correctly configured with env keys |
| `ShouldBroadcast` on events | ✅ | `ReservationCreated`, `ReservationConfirmed`, `ReservationCancelled`, `TableStatusChanged` all implement `ShouldBroadcast` |
| `broadcastOn()` channels | ✅ | Private user/restaurant channels; public hall channel |
| `broadcastWith()` payload | ✅ | All four events define payload |
| `routes/channels.php` | ✅ Exists | Defines `user.{id}`, `restaurant.{restaurantId}`, `hall.{hallId}` authorization callbacks |
| `EventServiceProvider` listener mapping | ✅ | Reservation events are mapped to notification listeners |
| `BROADCAST_CONNECTION=reverb` in `.env.example` | ✅ | Keys present |

### What Is Missing / Broken

| Component | Status | Detail |
|---|---|---|
| **`channels.php` not loaded** | 🔴 BROKEN | `bootstrap/app.php` calls `withRouting()` without the `channels:` parameter. The `channels.php` file exists but is **never required**. Channel authorization callbacks are never registered. Private channel subscriptions will fail with 403. |
| **Broadcast auth route `/broadcasting/auth` not registered** | 🔴 BROKEN | Confirmed via route enumeration. No `POST /broadcasting/auth` route exists. Clients cannot authenticate to private channels. |
| **`BroadcastServiceProvider` — auto-discovered but not explicitly registered** | ⚠️ PARTIAL | Present in `bootstrap/cache/services.php` (auto-discovered from vendor). The core broadcaster is available, but without channels registration and the auth route, it cannot function for private channels. |
| **No frontend integration** | 🔴 NOT PRESENT | No JavaScript/Echo setup, no Vite config for Reverb, no frontend event listeners. Broadcasting is backend-only. |
| **Queue dependency** | ⚠️ RISK | `ShouldBroadcast` events are dispatched via the queue (`QUEUE_CONNECTION=database`). If the queue worker is not running, all broadcasts are silently dropped. No fallback to synchronous broadcast. |
| **`TableStatusChanged` uses public `Channel`** | ⚠️ DESIGN | Hall layout channel is public — any connected client can receive table status changes for any hall. No auth callback for hall access despite one being defined in `channels.php` (which is never loaded anyway). |
| **Reminder notification never triggers broadcasting** | — | `ReservationReminderNotification` sends mail + database, not broadcast. Intentional, but worth noting. |

### Verdict
Broadcasting has correct event classes and channel definitions on paper. However, two structural gaps — the channels file not being loaded in `bootstrap/app.php` and the absence of the `/broadcasting/auth` route — mean **all private channel subscriptions will fail at runtime**. Only public channel broadcasts (`hall.*`) would work, and only after the channels file is manually required or `withBroadcasting()` is called.

---

## 3. Email Notification Coverage

### Business-Critical Notifications

| Trigger | Email | Database | Class | Queued | Dispatched By |
|---|---|---|---|---|---|
| Reservation created | ✅ | ✅ | `ReservationCreatedNotification` | ✅ | `SendReservationCreatedNotification` listener |
| Reservation confirmed | ✅ | ✅ | `ReservationConfirmedNotification` | ✅ | `SendReservationConfirmedNotification` listener |
| Reservation cancelled | ✅ | ✅ | `ReservationCancelledNotification` | ✅ | `SendReservationCancelledNotification` listener |
| Reservation reminder (1hr) | ✅ | ✅ | `ReservationReminderNotification` | ✅ | `reservations:reminders` command (scheduled) |
| User registration / email verification | ✅ | — | Laravel built-in | ✅ | `SendEmailVerificationNotification` |

### Missing Notifications

| Trigger | Status | Risk |
|---|---|---|
| **Payment success** | 🔴 MISSING | `PaymentService::confirm()` has a `// TODO: dispatch notification` comment. No event, listener, or notification class exists for payment confirmation. Customer receives no receipt after paying. |
| **Waiting list promotion** | 🔴 MISSING | `WaitingListService::promoteNext()` has `// TODO: dispatch notification to customer` comment. No notification is sent when a customer moves from waiting to notified status. The entire purpose of the waiting list is to notify customers — this renders the feature non-functional in practice. |
| **Reservation updated** | 🟠 MISSING | New `update` endpoint (P1-004) has no event dispatch or notification. Customer receives no confirmation when they change a booking. |
| **Order created** | 🟡 MISSING | `OrderService::create()` dispatches no event or notification. Kitchen and customer receive no signal. |
| **Order status transition** | 🟡 MISSING | Order transitions (accepted, ready, delivered) have no notifications. |
| **Password reset** | ✅ | Uses Laravel built-in `ResetPassword` notification. |

### Queue Dependency Risk
All notification listeners implement `ShouldQueue` with `$queue = 'notifications'`. This means:
- Notifications are only sent if a queue worker is processing the `notifications` queue.
- In development without a queue worker, **no email or database notification will be delivered**.
- No fallback exists. Operators who deploy without running a queue worker will see silent notification failure.

---

## 4. No-Show Workflow

### Implementation Level: **NOT IMPLEMENTED**

| Component | Status |
|---|---|
| `no_show` value in `ReservationStatus` enum | 🔴 ABSENT |
| Migration to add `no_show` to the DB enum column | 🔴 ABSENT |
| `ReservationService::markNoShow()` method | 🔴 ABSENT |
| `POST /reservations/{id}/no-show` route | 🔴 ABSENT |
| `reservations:mark-no-show` console command | 🔴 ABSENT |
| Scheduled auto-detection (e.g., if not checked-in after start_time + X minutes) | 🔴 ABSENT |
| Analytics integration (no-show rate, repeat offenders) | 🔴 ABSENT |
| Table release when no-show is marked | 🔴 ABSENT |

### Consequence
A reservation can only end in: `pending → expired` (via `reservations:expire` command) or `confirmed → completed/cancelled`. There is no way for restaurant staff to record that a confirmed customer simply never arrived. This affects:
- Table availability: a no-show table stays "confirmed" until staff manually cancel it or the expire job runs
- Customer trust scoring / blacklisting
- Analytics accuracy

This was listed as P1-008 in `RoadToProduction.md` but was **not implemented** during the P1 remediation pass. The `P1_BetaReadinessReport.md` lists it under "Requires Before Production (P2 issues)" — this is a misclassification; `RoadToProduction.md` explicitly labels it P1.

---

## 5. Test Integrity Audit

### Change Made
`tests/TestCase.php` was modified to override `call()`:

```php
public function call($method, $uri, $parameters = [], $cookies = [], $files = [], $server = [], $content = null)
{
    $this->app['auth']->forgetGuards();
    return parent::call($method, $uri, $parameters, $cookies, $files, $server, $content);
}
```

### Why `Auth::forgetGuards()` Was Required

**Root cause:** Laravel's `RequestGuard` (the base class for Sanctum's API token guard) stores the resolved user in `$this->user` after the first authentication call within a request. In production (PHP-FPM), each HTTP request boots a fresh PHP process, so this memoized value is always clean.

In tests using `RefreshDatabase`, the Laravel application container is instantiated **once per test class** (not per HTTP call). When `$this->withToken($token1)->postJson(...)` is called, the Sanctum guard resolves and caches user 1 in its `$user` property. When `$this->withToken($token2)->postJson(...)` is called next, the guard returns the cached user 1 despite the request having a different bearer token.

**Evidence from the audit:** Log entries confirmed that the second request's `auth_user_id` was 1 even with a different bearer token prefix (`2|68wYtQrf`). The guard's `setRequest()` method exists but is never called between test HTTP requests.

### Is This a Legitimate Fix or a Production Bug Mask?

**Verdict: Legitimate test isolation fix. Not a mask for a production bug.**

**Reasoning:**

1. **The production behavior is correct.** In PHP-FPM production, each request is a fresh process — the `RequestGuard` never carries a cached user from a previous request. The bug is exclusive to the testing environment.

2. **The fix is architecturally sound.** `Auth::forgetGuards()` discards the cached guard instances, forcing re-authentication on the next `Auth::guard()` call. This matches the production semantics (fresh auth per request) within the test environment.

3. **`TestCase::call()` is the correct hook.** It is called for every HTTP request made in a test, making it the right place to reset inter-request state. Laravel's own test utilities (`actingAs()`) work around this by directly setting the guard user, bypassing the token lookup — which is why tests using `actingAs()` don't hit this problem.

4. **No test was modified to pass where it should fail.** The fix corrects a test isolation defect that was causing a false failure: the test was asserting correct behavior (second user gets position 2) but the guard was returning the wrong user. After the fix, the correct behavior was observable and the test passed on real application logic.

5. **The Octane note.** If this application were ever run under Laravel Octane (long-lived PHP processes), this exact bug would surface in production too. `forgetGuards()` in `TestCase` is not a production safeguard — Octane requires separate handling (`octane:install` provides middleware for this). But this is not a production concern today.

### Risk Assessment of the Change
- **Scope:** Test-only. No production code was modified.
- **Regression risk:** Low. `forgetGuards()` returns the `AuthManager` to its unresolved state. Subsequent calls to `Auth::guard()` re-instantiate the guard using the current request's token. All other tests continue to work because they were either using `actingAs()` or making single-user single-request assertions.
- **Potential false-positive risk:** None identified. The change cannot cause a test to pass that should fail; it can only cause re-authentication for each request, which is the semantically correct behavior.

---

## 6. P1 Completion Score

### Completed P1 Items ✅

| P1 Issue | Claimed | Verified | Notes |
|---|---|---|---|
| P1-001 Authorization Coverage | ✅ | ✅ Partial | Policies exist; critical gaps in OrderController::transition and PaymentController::refund remain |
| P1-002 Email Verification | ✅ | ✅ | Route + controller methods correctly implemented |
| P1-003 Rate Limiting | ✅ | ✅ | Throttle middleware applied to auth routes |
| P1-004 Reservation Update Flow | ✅ | ✅ | Endpoint implemented with conflict re-check; minor concern: no status guard in service layer |
| P1-005 Double Booking Protection | ✅ | ✅ | `date:Y-m-d` cast + conflict check working |
| P1-006 Availability Engine | ✅ | ✅ | Date cast fix resolves engine correctness |
| P1-007 Working Hours | ✅ | ✅ | Dedicated PATCH endpoint implemented |
| P1-008 Analytics Completion | ✅ | ✅ | PHP-level replacements for MySQL SQL confirmed |
| P1-009 Marketplace Nearby | ✅ | ✅ | PHP Haversine confirmed |
| P1-010 Menu Variants | ✅ | ✅ | `$table` property confirmed |
| P1-011 Table Layout | ✅ | ✅ | Route order + fresh() fix confirmed |
| P1-012 Waiting List | ✅ | ✅ | All three sub-bugs confirmed fixed |

### Partially Completed Items ⚠️

| P1 Issue | Gap |
|---|---|
| P1-001 Authorization Coverage | `OrderController::transition` has a critical policy gap (see Section 1). `PaymentController::refund` has no ownership check. These were pre-existing gaps not introduced in this pass, but the P1 claim of "authorization coverage" is incomplete. |
| P1-013 Broadcasting / Realtime | `config/broadcasting.php` created and events are `ShouldBroadcast`. However `channels.php` is never loaded (`withBroadcasting()` or `channels:` param not added to `bootstrap/app.php`), and the `/broadcasting/auth` route is absent. Private channels will always return 403 at runtime. |

### Missing Items (Never Implemented)

| Issue | Source Document Classification | Actual Status |
|---|---|---|
| No-Show Status & Workflow | `RoadToProduction.md` P1-008 | **Not started.** No enum value, no service method, no route, no command. Misclassified as "P2" in `P1_BetaReadinessReport.md`. |
| Waiting List Promotion Notification | Implicit in P1-012 | Waiting list `promoteNext()` has `// TODO: dispatch notification`. Without this, the waiting list is inoperable in production — customers are never told a table is ready. |
| Payment Success Notification | — | `PaymentService::confirm()` has `// TODO: dispatch notification`. Customers receive no receipt. |
| Reservation Updated Notification | — | New `update` endpoint (P1-004) dispatches no event. |
| Manager operational access | Pre-P1 `MT-013`, deferred | `RestaurantPolicy::update()` excludes managers. Managers cannot operate menus, halls, tables, analytics, or working hours. |

### Technical Debt Introduced

| Debt Item | Location | Risk |
|---|---|---|
| **`Auth::forgetGuards()` in TestCase** | `tests/TestCase.php` | Low risk, legitimate fix. But it masks the fact that Octane would hit this in production — no Octane guard reset middleware is present. |
| **`JSON_PRESERVE_ZERO_FRACTION` on all responses** | `app/Helpers/ApiResponse.php` | Float-encoding for all API responses is now changed. Any client that expects integer JSON values for monetary fields (e.g., `50` not `50.0`) will break if the normalization in `PromotionController` or `DeliveryService` is not applied consistently to every float-valued field across all controllers. Not all monetary values have been audited. |
| **`array_filter()` with null exclusion in `ReservationService::update`** | `app/Services/ReservationService.php` | The `array_filter(fn ($v) => $v !== null)` approach cannot null out `special_requests` field. If a customer explicitly sends `"special_requests": null`, the filter removes it and the field is not cleared. A separate `array_key_exists` guard is applied for `special_requests` only — asymmetric logic is fragile. |
| **`ReservationPolicy::update` uses `canBeCancelled()`** | `app/Policies/ReservationPolicy.php` | Semantically incorrect: the policy for *updating* a reservation uses the *cancellability* status check. These could legitimately diverge (e.g., a restaurant might allow edits further out than cancellations). The naming creates future confusion. |

### Production Risks Remaining

| Risk | Severity | Description |
|---|---|---|
| **Order transitions non-functional** | 🔴 CRITICAL | Restaurant owners and managers cannot confirm or update order status via `POST /orders/{id}/transition`. Only super-admins can. This breaks the core order fulfillment workflow. |
| **Broadcasting auth fails at runtime** | 🔴 HIGH | `channels.php` never loaded; `/broadcasting/auth` route absent. All private channel subscriptions (`user.*`, `restaurant.*`) will fail with 403. Broadcast events fire but no client can receive them. |
| **Waiting list promotion silent** | 🔴 HIGH | `promoteNext()` updates status to "notified" but sends no notification. Customers will never know a table is ready for them. The feature is a no-op in production. |
| **No payment receipt** | 🔴 HIGH | `PaymentService::confirm()` has no notification dispatch. Customers receive no confirmation after payment. |
| **Payment refund unguarded** | 🔴 HIGH | Any authenticated user can call `POST /payments/{id}/refund`. No ownership or role check. |
| **No-show workflow missing** | 🟠 MEDIUM | Confirmed reservations that result in no-shows cannot be marked. Tables remain in "confirmed" state until manually cancelled or expire runs. Affects table availability accuracy. |
| **Queue required for notifications** | 🟠 MEDIUM | All notification listeners are `ShouldQueue`. A queue worker processing the `notifications` queue must be running continuously or all email/database notifications are silently dropped. |
| **Manager exclusion from operations** | 🟠 MEDIUM | Managers cannot update restaurants, configure menus, or view analytics. A restaurant with owner + managers is partially non-functional. |
| **Notifications for reservation updates missing** | 🟡 LOW | P1-004 update endpoint fires no event. Customers get no email/in-app confirmation after modifying a booking. |
