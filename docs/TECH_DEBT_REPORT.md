# Velora Technical Debt Report

**Generated:** 2026-06-14  
**Branch:** master  
**Audit scope:** `app/`, `routes/`, `database/migrations/`  
**Method:** Full codebase grep + static analysis — every finding is traced to a specific file and line.

---

## Summary

| Category | Count | Severity |
|---|---|---|
| Dead service classes (never injected) | 3 | High |
| Stubbed gateway integrations | 3 | High |
| Duplicate route verbs on same URI | 1 | Medium |
| Hardcoded magic constants | 4 | Medium |
| Scaffolded events (no service wiring) | 5 | Medium |
| Orphan model classes (no controller/service usage) | 3 | Low |
| N+1 query risk | 1 | Medium |
| Dead channel auth callback | 1 | Low |
| Neutralised migration (no-op) | 1 | Low |
| Dead web route | 1 | Low |

**Total findings: 23**

---

## TD-001 — Dead Service Classes (never injected into any controller)

**Severity:** High  
**Files:**
- [`app/Services/BranchService.php`](../app/Services/BranchService.php)
- [`app/Services/HallService.php`](../app/Services/HallService.php)
- [`app/Services/TableService.php`](../app/Services/TableService.php)

**Finding:** All three service classes exist and contain real business logic (soft-delete protection, event dispatch, bulk layout update) but are never referenced anywhere. `BranchController`, `HallController`, and `TableController` each re-implement equivalent logic directly in the controller.

Grep confirms zero `use App\Services\BranchService`, `HallService`, or `TableService` imports outside the service files themselves.

**Consequence:** Business rules live in two places. A future developer who adds a check to `BranchService::delete()` will not affect `BranchController::destroy()` — the protection silently does not apply.

**Recommended fix:** Inject each service into its corresponding controller via constructor injection. Remove the duplicate inline logic from the controllers.

---

## TD-002 — Stubbed Payment Gateway Integrations

**Severity:** High  
**File:** [`app/Services/PaymentService.php`](../app/Services/PaymentService.php) — lines 123–141

```php
private function initiatePaymob(Payment $payment): array
{
    // TODO: Integrate Paymob API
    return ['gateway' => 'paymob', 'payment_key' => null, 'status' => 'pending_integration'];
}

private function initiateStripe(Payment $payment): array
{
    // TODO: Integrate Stripe PaymentIntent API
    return ['gateway' => 'stripe', 'client_secret' => null, 'status' => 'pending_integration'];
}

private function initiateFawry(Payment $payment): array
{
    // TODO: Integrate Fawry API
    return ['gateway' => 'fawry', 'reference_number' => null, 'status' => 'pending_integration'];
}
```

**Finding:** Three payment gateways (`PAYMOB`, `STRIPE`, `FAWRY`) are registered as valid `PaymentGateway` enum values and reachable via `POST /api/v1/payments/initiate`, but all three return `null` credentials with `status: 'pending_integration'`. The `CASH` gateway is the only working path.

**Consequence:** Any order or reservation paying via Paymob, Stripe, or Fawry silently receives a payment record with `null` gateway credentials. There is no runtime warning to the client. Clients may proceed believing payment was initiated.

**Recommended fix:** Either implement the gateway adapters or return a `501 Not Implemented` HTTP error for unimplemented gateways until they are ready.

---

## TD-003 — Duplicate Route Verbs on the Same URI

**Severity:** Medium  
**File:** [`routes/api.php`](../routes/api.php) — lines 123–124

```php
Route::put('{reservation}',   [ReservationController::class, 'update']);
Route::patch('{reservation}', [ReservationController::class, 'update']);
```

**Finding:** Both `PUT` and `PATCH` are registered for `api/v1/reservations/{reservation}` and both map to the same controller action. Laravel registers these as two separate routes (confirmed via `route:list`), meaning the routing table carries a redundant entry.

**Consequence:** Doubled routing overhead and documentation confusion (OpenAPI clients that obey HTTP semantics will treat `PUT` and `PATCH` as different operations with different payload requirements).

**Recommended fix:** Use `Route::match(['PUT', 'PATCH'], ...)` to express the intention in a single route declaration, or drop `PUT` since partial updates are the actual behaviour.

---

## TD-004 — Hardcoded Tax Rate (duplicated)

**Severity:** Medium  
**Files:**
- [`app/Services/PaymentService.php`](../app/Services/PaymentService.php) — line 147
- [`app/Models/Order.php`](../app/Models/Order.php) — line 64

```php
$tax = round($subtotal * 0.14, 2); // 14% VAT example
```

**Finding:** The 14% VAT rate is hardcoded as a magic number in two independent places. If the rate changes (e.g. to the 15% rate that Egypt moved to), both sites must be updated in sync or invoices and order totals will diverge.

**Recommended fix:** Extract to `config('app.vat_rate')` or a dedicated `config/tax.php`, read in both places. A single constant prevents drift.

---

## TD-005 — Hardcoded Wait-Time Estimate (magic 20-minute constant)

**Severity:** Low  
**File:** [`app/Services/WaitingListService.php`](../app/Services/WaitingListService.php) — lines 51, 118, 134

```php
'estimated_wait_minutes' => $position * 20, // simple estimate
```

**Finding:** The magic constant `20` appears three times in `WaitingListService`. All three must be changed together if the estimate logic evolves. There is no configurable per-restaurant or per-branch wait estimate.

**Recommended fix:** Extract to a named constant (`const MINUTES_PER_POSITION = 20`) or a config value. Mark clearly in docs that this is a rough estimate until ML-based prediction is implemented.

---

## TD-006 — Scaffolded Broadcast Events (no service wiring)

**Severity:** Medium  
**Files:**
- [`app/Events/MessageSent.php`](../app/Events/MessageSent.php)
- [`app/Events/MessageRead.php`](../app/Events/MessageRead.php)
- [`app/Events/UserTyping.php`](../app/Events/UserTyping.php)
- [`app/Events/CallStarted.php`](../app/Events/CallStarted.php)
- [`app/Events/CallEnded.php`](../app/Events/CallEnded.php)

**Finding:** All five event classes are fully typed and implement `ShouldBroadcast`, but `grep` finds zero calls to `event(new MessageSent(...))`, `event(new CallStarted(...))` etc. anywhere in the codebase. They will never be dispatched until Chat and Call services are built.

**Consequence:** No functional issue today. The risk is that a future developer dispatches these events without realising that the corresponding channel auth in `routes/channels.php` returns `false` (intentionally), which will silently block all client subscriptions.

**Recommended fix:** Add `@scaffolded` PHPDoc to each class and a comment pointing to the channel auth stub. Track implementation in the issue tracker. When Chat/Call services are built, update the channel auth callback on `chat.{chatId}` simultaneously.

---

## TD-007 — Dead Channel Auth Callback (`chat.{chatId}` always returns `false`)

**Severity:** Low  
**File:** [`routes/channels.php`](../routes/channels.php) — lines 106–113

```php
Broadcast::channel('chat.{chatId}', function ($user, int $chatId) {
    // TODO: resolve chat participants from Chat model and check user membership.
    // Returning false until Chat feature is implemented to prevent open access.
    return false;
});
```

**Finding:** The channel definition exists and accepts auth requests, but always denies them. This is intentional (security default) but creates a confusing developer experience: subscribing clients receive `403 Forbidden` with no descriptive error.

**Recommended fix:** Document the `false` return explicitly in `REALTIME_ARCHITECTURE.md` (already done) and add a log line so that auth failures for this channel are visible during development: `Log::debug('chat channel auth blocked — pending Chat feature implementation')`.

---

## TD-008 — N+1 Query Risk in `MarketplaceService::nearby()`

**Severity:** Medium  
**File:** [`app/Services/MarketplaceService.php`](../app/Services/MarketplaceService.php) — lines 39–58

```php
$restaurants = Restaurant::where('status', 'active')
    ->with([...])
    ->get();  // ← loads ALL active restaurants into memory

// then a second full query:
$items = Restaurant::whereIn('id', $nearbyIds)
    ->where('status', 'active')
    ->with(['branches'])
    ->get();  // ← loads them all again
```

**Finding:** `nearby()` fetches **all active restaurants** into a PHP collection, filters them in PHP via Haversine, then runs a second `Restaurant::whereIn()` query to re-fetch the same records with a different eager-load set. On a dataset with thousands of restaurants this is both a memory issue (entire table in PHP heap) and an unnecessary second query.

**Consequence:** Acceptable in beta with small data, but will degrade to O(N) memory and 2× query count as the restaurant count grows. There is no pagination pushed into the database.

**Recommended fix options:**
1. Use a MySQL `ST_Distance_Sphere` or PostGIS query to filter at the database level.
2. At minimum, merge the two queries into one and remove the double load.

---

## TD-009 — Orphan Model Classes (no controller or service usage found)

**Severity:** Low  
**Files:**

| Model | Status |
|---|---|
| [`app/Models/BirthdayOffer.php`](../app/Models/BirthdayOffer.php) | Schema + model defined. No controller, service, or route references found. |
| [`app/Models/Reward.php`](../app/Models/Reward.php) | Schema + model defined. No controller, service, or route references found. |
| [`app/Models/MenuAvailability.php`](../app/Models/MenuAvailability.php) | Defined and referenced only by `MenuItem::ingredients()` — not by any controller or service that reads availability windows. |

**Finding:** `BirthdayOffer` and `Reward` have no callers outside their own model file. They represent planned features (birthday promotions, loyalty reward catalogue) that were data-modelled but never wired to any feature surface.

**Consequence:** Dead schema weight. Migrations for these tables run on every fresh install, but the data is never written or read by the application.

**Recommended fix:** Either implement the feature surface or remove the models + migrations. Do not leave partially-implemented features as permanent dead code.

---

## TD-010 — Neutralised Migration (tracked no-op)

**Severity:** Low (informational)  
**File:** [`database/migrations/2024_01_01_000001_create_users_table.php`](../database/migrations/2024_01_01_000001_create_users_table.php)

**Finding:** This migration was intentionally neutralised in a prior session (P0-001 fix) to resolve a duplicate `CREATE TABLE users` conflict. The file contains a comment explaining why it is a no-op.

**Consequence:** No functional issue. The file must not be deleted (existing deployments that have already run this migration would fail fresh `migrate:rollback`). It adds a small amount of noise to `migration:status` output.

**Recommended fix:** No action required. The comment is sufficient. Document in deployment runbooks that this migration intentionally does nothing.

---

## TD-011 — Dead Web Route

**Severity:** Low  
**File:** [`routes/web.php`](../routes/web.php)

```php
Route::get('/', function () {
    return view('welcome');
});
```

**Finding:** This is the default Laravel welcome route. Velora is a pure API application. `GET /` returns 404 in production (the `welcome` view does not exist or is not served) and is the cause of the permanently failing `ExampleTest`. The route is loaded by the framework but serves no purpose.

**Consequence:** The route itself is harmless. The `ExampleTest` that tests it will never pass and creates permanent noise in the test output (1 failing test across all runs).

**Recommended fix:** Either delete `routes/web.php` entirely (safe for a pure API) or update `ExampleTest` to test an actual API health endpoint (`GET /up`).

---

## TD-012 — `OrderCreated` Has No FCM Push to Restaurant Staff

**Severity:** Medium  
**File:** [`app/Events/OrderCreated.php`](../app/Events/OrderCreated.php), [`app/Services/OrderService.php`](../app/Services/OrderService.php)

**Finding:** When an order is created, a `OrderCreated` broadcast event fires on `private-restaurant.{restaurantId}` (for real-time UI) but no FCM push notification is sent to restaurant staff. Staff who are not actively viewing the dashboard will miss new orders entirely.

**Consequence:** If the restaurant owner/manager has the app closed (mobile background), incoming orders are silent. Depends on staff always having the app open.

**Recommended fix:** Create an `OrderCreatedNotification` targeted at all active `restaurant-owner` and `restaurant-manager` users for the given restaurant. Fan-out is required (one notification per staff member). This is intentionally deferred from the current implementation due to the fan-out complexity — track it explicitly.

---

## Debt by Priority

### Fix immediately (blocks production correctness)

| ID | Finding |
|---|---|
| TD-002 | Stubbed gateways accept requests and silently return null credentials |
| TD-001 | Dead services — business protection rules are unreachable |

### Fix before scale (correctness under load)

| ID | Finding |
|---|---|
| TD-008 | N+1 / full-table load in `nearby()` |
| TD-004 | Hardcoded VAT rate in two places |
| TD-012 | Missing FCM push for restaurant staff on new orders |

### Fix before next feature sprint (code hygiene)

| ID | Finding |
|---|---|
| TD-003 | Duplicate PUT+PATCH route |
| TD-005 | Magic 20-minute wait constant |
| TD-006 | Scaffolded events have no wiring and no tracking ticket |
| TD-007 | Chat channel auth always-false should log a dev hint |

### Low priority / informational

| ID | Finding |
|---|---|
| TD-009 | Orphan BirthdayOffer, Reward, MenuAvailability models |
| TD-010 | Neutralised no-op migration |
| TD-011 | Dead web route + failing ExampleTest |
