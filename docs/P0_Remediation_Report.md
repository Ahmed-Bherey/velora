# P0 Critical Blockers — Remediation Report

**Date:** 2026-06-11  
**Engineer:** Principal Laravel Architect + Senior Security Engineer  
**Scope:** All P0 issues identified in `docs/RoadToProduction.md`  
**Status:** ✅ ALL P0 ISSUES RESOLVED — 42/42 tests pass

---

## Summary Table

| Issue | Title | Status | Tests Added |
|-------|-------|--------|-------------|
| P0-001 | Duplicate Users Migration | ✅ Fixed | 6 |
| P0-002 | Group Booking Routes Unprotected | ✅ Fixed | 16 |
| P0-003 | Dual Class in MarketplaceService | ✅ Fixed | 8 |
| P0-004 | Webhook Signature Verification Missing | ✅ Fixed | 12 |
| P0-ENV-1 | Test DB config (MySQL, no server) | ✅ Fixed | — |
| P0-ENV-2 | Spatie permission migrations not published | ✅ Fixed | — |
| P0-ENV-3 | Sanctum migrations not published | ✅ Fixed | — |
| P0-ENV-4 | Rate limiter `api` not defined | ✅ Fixed | — |
| P0-ENV-5 | `AuthorizesRequests` trait missing from Controller | ✅ Fixed | — |
| P0-ENV-6 | `HttpException` not handled in exception handler | ✅ Fixed | — |

---

## P0-001 — Duplicate Users Migration

### Root Cause
Two migration files both attempted to `CREATE TABLE users`:
- `0001_01_01_000000_create_users_table.php` — Laravel default, runs first
- `2024_01_01_000001_create_users_table.php` — Project duplicate, runs second

The project-specific file added `phone` and `deleted_at` columns not present in the default. On a fresh `php artisan migrate`, the second file crashed with "table already exists". The application could not be deployed.

### Affected Files
- `database/migrations/0001_01_01_000000_create_users_table.php`
- `database/migrations/2024_01_01_000001_create_users_table.php`

### Fix Applied
1. **Canonical migration** (`0001_*`): Added `phone` (nullable, max 20) and `softDeletes()` columns that were previously only in the duplicate.
2. **Duplicate migration** (`2024_01_01_000001_*`): Neutralised to a tracked no-op. Both `up()` and `down()` are empty with explanatory comments. The file is kept in git so deployments that already ran it don't fail during `migrate:status` checks.

### Bonus fix: MySQL raw SQL in reservations migration
`2024_01_01_000006_create_reservations_table.php` contained a raw `ALTER TABLE reservations ADD INDEX` statement (MySQL syntax) that also failed on SQLite. Replaced with portable Blueprint `$table->index()` call.

### Tests Added
`tests/Feature/P0/MigrationIntegrityTest.php` — 6 tests:
- users table exists after migration
- users table has all required project columns (phone, deleted_at)
- no duplicate table creation error
- supporting tables (password_reset_tokens, restaurants, reservations) exist
- user can be created with phone column
- user supports soft delete

---

## P0-002 — Group Booking Routes Unprotected

### Root Cause
Five group booking routes were defined **outside** the `auth:sanctum` middleware group in `routes/api.php`. The closing `});` of the auth middleware group appeared at line ~261, but the group booking routes were appended at lines 263–272 — after that closing brace. Any unauthenticated HTTP client could create, view, confirm, and cancel group bookings without a token.

### Affected Files
- `routes/api.php`
- `app/Http/Controllers/Api/V1/Event/GroupBookingController.php`

### Fix Applied
1. **Routes**: Moved the entire `prefix('group-bookings')` group and the `restaurants/{restaurant}/group-bookings` route inside the `auth:sanctum` middleware group.
2. **Controller rewrite**: Added `$this->authorize()` calls using a new `GroupReservationPolicy`:
   - `show()` — policy `view`: owner of the booking or restaurant staff
   - `confirm()` — policy `confirm`: restaurant staff/owner only
   - `cancel()` — policy `cancel`: booking owner or restaurant staff
   - `index()` — existing `authorize('update', $restaurant)` kept
3. **Policy created**: `app/Policies/GroupReservationPolicy.php`
   - `view(User $user, GroupReservation $booking)` — booking owner or restaurant staff
   - `create(User $user)` — always true for authenticated users
   - `confirm(User $user, GroupReservation $booking)` — restaurant staff only
   - `cancel(User $user, GroupReservation $booking)` — booking owner or restaurant staff
4. **Policy registered**: `app/Providers/AppServiceProvider.php` — `Gate::policy(GroupReservation::class, GroupReservationPolicy::class)`

### Tests Added
`tests/Feature/P0/GroupBookingAuthTest.php` — 16 tests covering:
- 6 guest (unauthenticated) tests — all must return 401
- 4 customer positive tests — create (201), view own (200), cancel own (200), list own (200)
- 4 cross-user negative tests — cannot view/cancel other's booking (403), cannot confirm (403), cannot list restaurant bookings (403)
- 2 owner tests — confirm (200), list all restaurant bookings (200)

---

## P0-003 — Dual Class in MarketplaceService.php

### Root Cause
`app/Services/MarketplaceService.php` contained two PHP class definitions in a single file:
1. `class MarketplaceService` (correct)
2. `class DeliveryService` (duplicate of the real class in `DeliveryService.php`)

PHP/PSR-4 autoloading requires one class per file. When the autoloader loaded `MarketplaceService.php`, it also defined `DeliveryService`, causing "class already declared" errors. The real `DeliveryService.php` file existed separately and was correct.

### Affected Files
- `app/Services/MarketplaceService.php`

### Fix Applied
Rewrote `MarketplaceService.php` to contain **only** the `MarketplaceService` class. The spurious `DeliveryService` class (lines 68–139 of the original) was removed. No changes to `DeliveryService.php`.

`MarketplaceService` retains its four methods:
- `featured()` — paginated featured restaurants
- `sponsored()` — paginated sponsored restaurants
- `nearby(float $lat, float $lng, int $radiusKm)` — location-based search
- `addFeaturedListing(Restaurant $restaurant, int $durationDays, float $fee)` — featured listing management

### Tests Added
`tests/Feature/P0/MarketplaceServiceTest.php` — 8 tests:
- MarketplaceService resolves from container
- DeliveryService resolves from container
- MarketplaceService is NOT instanceof DeliveryService
- DeliveryService is NOT instanceof MarketplaceService
- MarketplaceService.php contains exactly one class definition (regex assertion)
- DeliveryService.php contains exactly one class definition
- `featured()` returns LengthAwarePaginator
- `sponsored()` returns LengthAwarePaginator

---

## P0-004 — Webhook Signature Verification Missing

### Root Cause
`PaymentController::webhook()` accepted any POST request claiming to be a gateway webhook and immediately marked the referenced payment as PAID — with zero cryptographic verification. An attacker who knew any valid `payment_number` (exposed in all API responses) could forge a webhook and mark any PENDING payment as PAID, obtaining goods or services without paying.

### Affected Files
- `app/Http/Controllers/Api/V1/Payment/PaymentController.php`
- `config/services.php`

### New Files Created
- `app/Services/WebhookVerificationService.php`

### Fix Applied

**`app/Services/WebhookVerificationService.php`** — New service implementing per-gateway cryptographic verification:

| Gateway | Algorithm | Header/Field | Replay Protection |
|---------|-----------|-------------|-------------------|
| Stripe | HMAC-SHA256 over `"{t}.{rawBody}"` | `Stripe-Signature: t=…,v1=…` | 300s timestamp tolerance window |
| Paymob | HMAC-SHA512 over 20 concatenated fields | `?hmac=` query param | None (per-payload HMAC) |
| Fawry | SHA-256 over field concatenation with security key | `messageSignature` body field | None (per-payload hash) |
| Cash | N/A | N/A | Always rejected |

`fail()` method: logs warning and calls `abort(400)`. Never returns 401/403/404 to avoid information leakage to attackers.

**`config/services.php`** — Added webhook secret configurations:
```php
'stripe' => [
    'webhook_secret'         => env('STRIPE_WEBHOOK_SECRET'),
    'webhook_tolerance_secs' => (int) env('STRIPE_WEBHOOK_TOLERANCE', 300),
],
'paymob' => ['hmac_secret' => env('PAYMOB_HMAC_SECRET')],
'fawry'  => ['security_key' => env('FAWRY_SECURITY_KEY')],
```

**`PaymentController::webhook()`** — Full rewrite with 5-step hardened flow:
1. Parse `X-Gateway` header → `PaymentGateway` enum (400 if missing/unknown)
2. Delegate to `WebhookVerificationService::verify()` (400 on any failure)
3. Locate payment by `payment_number` (200 "Acknowledged" if not found — no info leak)
4. Idempotency: if already PAID return 200 "Already processed"
5. Confirm payment and return 200 "Payment confirmed"

### Tests Added
`tests/Feature/P0/WebhookSecurityTest.php` — 12 tests:
- No X-Gateway header → 400
- Unknown gateway → 400
- Cash gateway → 400 (no such webhook)
- Stripe: missing Signature header → 400
- Stripe: invalid signature → 400
- Stripe: stale timestamp (10 min old) → 400 (replay protection)
- Stripe: tampered payload (body differs from signed) → 400
- Idempotency: already-PAID payment re-sent → 200 "Already processed", DB unchanged
- Unknown payment_number → 200 "Acknowledged" (no info leak)
- Valid Stripe signature → 200 "Payment confirmed", DB updated to PAID
- Valid Stripe signature → payment_logs row created
- Attacker without secret → 400, payment stays PENDING

---

## Environment Issues Discovered and Fixed

During test execution, several application configuration gaps were discovered. These are not new bugs introduced by this session, but pre-existing misconfigurations that prevented the test suite from running at all.

### P0-ENV-1: Tests pointed at MySQL (no server running)
**`phpunit.xml`**: Changed `DB_CONNECTION=mysql` / `DB_DATABASE=restaurant_reservation_test` to `DB_CONNECTION=sqlite` / `DB_DATABASE=:memory:`. The application already used SQLite for local dev (confirmed by `database/database.sqlite`).

### P0-ENV-2: Spatie permission migrations not published
Ran: `php artisan vendor:publish --provider="Spatie\Permission\PermissionServiceProvider"`  
Published: `2026_06_10_234415_create_permission_tables.php`

### P0-ENV-3: Sanctum migrations not published
Ran: `php artisan vendor:publish --tag=sanctum-migrations`  
Published: `create_personal_access_tokens_table.php`

### P0-ENV-4: API rate limiter not defined
`AppServiceProvider::boot()` now registers the `api` rate limiter that `throttleApi()` references:
```php
RateLimiter::for('api', function (Request $request) {
    return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
});
```

### P0-ENV-5: `AuthorizesRequests` trait missing from base Controller
`app/Http/Controllers/Controller.php` was a bare abstract class with no traits. Added `AuthorizesRequests` and `ValidatesRequests` traits so `$this->authorize()` works in all controllers.

### P0-ENV-6: `HttpException` not handled in exception Handler
`app/Exceptions/Handler.php::handleApiException()` handled `NotFoundHttpException` and `AccessDeniedHttpException` (both subtypes of `HttpException`) but not the base `HttpException`. Added a catch-all handler that forwards the exception's own status code.

### P0-ENV-7: User model missing `$guard_name`
`app/Models/User.php` uses `HasRoles` but didn't declare `protected string $guard_name = 'sanctum'`. Spatie looked up roles under the default `web` guard, but the seeder created all roles under `sanctum`. Added the property.

---

## Files Changed (Complete List)

| File | Change Type | Purpose |
|------|-------------|---------|
| `database/migrations/0001_01_01_000000_create_users_table.php` | Modified | Added phone, softDeletes |
| `database/migrations/2024_01_01_000001_create_users_table.php` | Modified | Neutralised to no-op |
| `database/migrations/2024_01_01_000006_create_reservations_table.php` | Modified | Fixed raw MySQL ADD INDEX syntax |
| `database/migrations/2026_06_10_234415_create_permission_tables.php` | Created | Published from Spatie vendor |
| `database/migrations/*_create_personal_access_tokens_table.php` | Created | Published from Sanctum vendor |
| `routes/api.php` | Modified | Moved group booking routes inside auth:sanctum |
| `app/Http/Controllers/Api/V1/Event/GroupBookingController.php` | Rewritten | Added $this->authorize() calls |
| `app/Http/Controllers/Api/V1/Payment/PaymentController.php` | Modified | Hardened webhook() method |
| `app/Http/Controllers/Controller.php` | Modified | Added AuthorizesRequests trait |
| `app/Services/MarketplaceService.php` | Rewritten | Removed duplicate DeliveryService class |
| `app/Services/WebhookVerificationService.php` | Created | HMAC verification per gateway |
| `app/Policies/GroupReservationPolicy.php` | Created | Authorization for group bookings |
| `app/Providers/AppServiceProvider.php` | Modified | Register policy + rate limiter |
| `app/Models/User.php` | Modified | Added guard_name = 'sanctum' |
| `app/Exceptions/Handler.php` | Modified | Added HttpException handling |
| `config/services.php` | Modified | Added webhook secrets |
| `phpunit.xml` | Modified | Switched to SQLite in-memory for tests |
| `tests/Feature/P0/MigrationIntegrityTest.php` | Created | 6 migration tests |
| `tests/Feature/P0/GroupBookingAuthTest.php` | Created | 16 auth/authz tests |
| `tests/Feature/P0/MarketplaceServiceTest.php` | Created | 8 PSR-4 compliance tests |
| `tests/Feature/P0/WebhookSecurityTest.php` | Created | 12 security tests |
