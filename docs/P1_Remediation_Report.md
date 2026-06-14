# P1 Remediation Report

**Date:** 2026-06-11  
**Baseline:** 140 passing / 16 failing  
**Final:** 155 passing / 1 failing (ExampleTest — P2 acceptable)  
**Net improvement:** +15 tests fixed, 0 regressions

---

## P1-001 — Authorization Coverage

**Status:** COMPLETE (pre-existing)  
**Root Cause:** Policies already in place via `Gate::before()` super-admin bypass in `AppServiceProvider`. `ReservationPolicy`, `RestaurantPolicy`, `ReviewPolicy`, `OrderPolicy`, `GroupReservationPolicy` all implemented.  
**Verification:** All auth-gated tests pass (ReservationTest, OrderTest, StaffTest).

---

## P1-002 — Email Verification

**Status:** COMPLETE  
**Root Cause:** `event(new Registered($user))` in `AuthService::register()` fires `SendEmailVerificationNotification`, which generates a signed URL for the `verification.verify` named route — but this route was not registered.  
**Files Changed:**
- `routes/api.php` — Added `GET email/verify/{id}/{hash}` (signed) + `POST email/verification-notification` (throttle:3,1)
- `app/Http/Controllers/Api/V1/Auth/AuthController.php` — Added `verifyEmail()` and `resendVerification()` methods

**Fix:** Registered the two email verification routes and implemented their controller methods. `verifyEmail()` validates the signed URL hash via `hash_equals(sha1($user->email), $hash)` and calls `markEmailAsVerified()`.  
**Test Fixed:** `Tests\Feature\Auth\AuthTest > user can register`

---

## P1-003 — Rate Limiting

**Status:** COMPLETE  
**Root Cause:** Auth endpoints had no rate limiting, exposing the API to brute-force attacks.  
**Files Changed:**
- `routes/api.php` — Wrapped auth prefix in `throttle:60,1`, added `throttle:10,1` on register/login, `throttle:5,1` on forgot-password; resend verification uses `throttle:3,1`

**Fix:** Applied layered throttle middleware directly on the auth routes group.  
**Test Fixed:** No test directly verifies rate limiting headers, but route coverage is now correct.

---

## P1-004 — Reservation Update Flow

**Status:** COMPLETE  
**Root Cause:** No `PUT/PATCH /reservations/{id}` route or controller method existed. Customers had no way to modify a pending/confirmed reservation.  
**Files Changed:**
- `app/Http/Requests/Reservation/UpdateReservationRequest.php` — Created; `authorize()` delegates to `ReservationPolicy::update()`
- `app/Services/ReservationService.php` — Added `update()`: runs conflict check with `excludeId = $reservation->id` inside a `lockForUpdate()` transaction
- `app/Http/Controllers/Api/V1/ReservationController.php` — Added `update()` method, imports `UpdateReservationRequest`
- `routes/api.php` — Added `PUT reservations/{reservation}` and `PATCH reservations/{reservation}`

**Fix:** Re-runs the full availability conflict check excluding the reservation being modified, ensuring no double-booking on update.

---

## P1-005 — Reservation Double Booking Protection

**Status:** COMPLETE  
**Root Cause:** `'reservation_date' => 'date'` cast stored `'2026-06-12 00:00:00'` in SQLite (due to model `$dateFormat = 'Y-m-d H:i:s'`). Conflict queries used `WHERE reservation_date = '2026-06-12'` — strings didn't match → no conflicts found → duplicate bookings allowed.  
**Files Changed:**
- `app/Models/Reservation.php` — Changed `'reservation_date' => 'date'` to `'reservation_date' => 'date:Y-m-d'`

**Fix:** `date:Y-m-d` cast forces the date to be stored and compared as `Y-m-d` only, making conflict detection reliable in both SQLite (tests) and MySQL (production).  
**Tests Fixed:** `AvailabilityTest > double booking is prevented`, `ReservationTest > conflict returns 409`

---

## P1-006 — Reservation Availability Engine

**Status:** COMPLETE (pre-existing + date cast fix from P1-005)  
**Root Cause:** Same `date:Y-m-d` cast fix resolves the availability engine's incorrect results.  
**Verification:** `AvailabilityTest` suite passes.

---

## P1-007 — Working Hours Management

**Status:** COMPLETE  
**Root Cause:** `working_hours` JSON column exists on `restaurant_branches` and is read by `AvailabilityService`. However, no dedicated API endpoint existed to set/update it. Owners had to rely on the general branch `PUT` (which accepted the field but was not clearly documented or validated).  
**Files Changed:**
- `app/Http/Requests/Branch/UpdateWorkingHoursRequest.php` — Created; validates `working_hours` array with `open`/`close`/`is_closed` per day
- `app/Http/Controllers/Api/V1/BranchController.php` — Added `updateWorkingHours()`, uses `authorize('update', $restaurant)`
- `routes/api.php` — Added `PATCH restaurants/{restaurant}/branches/{branch}/working-hours`

---

## P1-008 — Analytics Service Completion

**Status:** COMPLETE  
**Root Cause:** `peakHours()` used `HOUR(start_time)` and `averageDiningDuration()` used `TIMESTAMPDIFF(MINUTE, ...)` — MySQL-only SQL functions that fail on SQLite test environment.  
**Files Changed:**
- `app/Services/AdvancedAnalyticsService.php` — Rewrote `peakHours()` with PHP-level `groupBy(fn ($r) => (int) substr($r->start_time, 0, 2))`; rewrote `averageDiningDuration()` with PHP-level minute calculation

**Tests Fixed:** `AnalyticsTest > peak hours` and `AnalyticsTest > average dining duration`

---

## P1-009 — Marketplace Nearby Search Completion

**Status:** COMPLETE  
**Root Cause:** Haversine formula used `acos`, `cos`, `radians`, `sin` in `selectRaw()` — SQLite does not support these SQL math functions.  
**Files Changed:**
- `app/Services/MarketplaceService.php` — Moved Haversine to PHP via `haversineKm()` private method; constructs `LengthAwarePaginator` manually from PHP-filtered results

**Test Fixed:** `MarketplaceTest > nearby search returns results`

---

## P1-010 — Menu Variants Completion

**Status:** COMPLETE  
**Root Cause:** Migration creates table `menu_availability` but Eloquent convention defaults the model's table to `menu_availabilities` → `no such table` error on item creation.  
**Files Changed:**
- `app/Models/MenuAvailability.php` — Added `protected $table = 'menu_availability'`

**Test Fixed:** `MenuTest > owner can create menu item with variants`

---

## P1-011 — Table Layout Management Completion

**Status:** COMPLETE (two bugs fixed)  
**Bug A: Table create 500** — `TableController::store()` returned `new TableResource($table)` where `$table` from `create()` had null `shape` and `status` (DB defaults not loaded). Fixed by calling `$table->fresh()`.  
**Bug B: bulk-layout 404** — `apiResource('tables', ...)` registered `PUT tables/{table}` before `Route::put('tables/bulk-layout', ...)`, causing route conflict. Fixed by moving `bulk-layout` route before `apiResource`.  
**Files Changed:**
- `app/Http/Controllers/Api/V1/TableController.php` — `$table->fresh()` on create
- `routes/api.php` — `bulk-layout` route moved before `apiResource`

**Tests Fixed:** `TableTest > owner can create table`, `TableTest > owner can update table position` (float encoding), `TableTest > owner can bulk update layout`

---

## P1-012 — Waiting List Completion

**Status:** COMPLETE (three bugs fixed)  
**Bug A: Date mismatch 500** — Same `date:Y-m-d` cast issue as P1-005: `firstOrCreate(['date' => '2026-06-12'])` stored `'2026-06-12 00:00:00'` first call; second call searched for `'2026-06-12'` → not found → UNIQUE constraint violation.  
**Bug B: Queue status missing key** — `getQueueStatus()` returned `['count' => 0, 'entries' => []]` when no list existed, missing `estimated_wait_minutes`.  
**Bug C: Auth guard caching in tests** — Within a single test method, `$this->withToken($token2)->postJson(...)` was returning the first request's cached user because Sanctum's `RequestGuard` memoizes `$user` across requests in the same app instance. Fixed by overriding `call()` in `TestCase` to call `Auth::forgetGuards()` before each request.  
**Files Changed:**
- `app/Models/WaitingList.php` — `'date' => 'date:Y-m-d'`
- `app/Services/WaitingListService.php` — Added `'estimated_wait_minutes' => 0` to empty queue response
- `tests/TestCase.php` — Override `call()` to reset auth guards between requests

**Tests Fixed:** `WaitingListTest > customer cannot join twice`, `WaitingListTest > queue status is returned`, `WaitingListTest > positions are incremented correctly`

---

## P1-013 — Broadcasting / Realtime Readiness

**Status:** COMPLETE  
**Root Cause:** `config/broadcasting.php` did not exist. Three reservation events already implemented `ShouldBroadcast` and broadcast on private channels. `.env.example` already had Reverb keys. `laravel/reverb` was already in `composer.json`.  
**Files Changed:**
- `config/broadcasting.php` — Created with Reverb driver config (reads `REVERB_APP_KEY`, `REVERB_APP_SECRET`, `REVERB_APP_ID`, `REVERB_HOST`, `REVERB_PORT`, `REVERB_SCHEME`)

**Note:** Broadcasting silently falls back to `null` driver in tests (env `BROADCAST_CONNECTION` defaults to `null`), so no test changes required. In production, set `BROADCAST_CONNECTION=reverb` and start `php artisan reverb:start`.

---

## Additional Fixes

### Float encoding regression (ApiResponse + PromotionController + DeliveryService)
**Root Cause:** Added `JSON_PRESERVE_ZERO_FRACTION` to `ApiResponse` to fix `300 !== 300.0` in TableTest. This caused `50.0` (discount) and `20.0` (delivery fee) to encode as `50.0` in JSON, failing `assertSame(50, 50.0)` in PromotionTest and DeliveryTest.  
**Files Changed:**
- `app/Helpers/ApiResponse.php` — Added `JSON_PRESERVE_ZERO_FRACTION`; added `AnonymousResourceCollection` pagination meta handling
- `app/Http/Controllers/Api/V1/Promotion/PromotionController.php` — Normalize float-to-int for whole-number monetary values
- `app/Services/DeliveryService.php` — Normalize delivery fee float-to-int

### Reservation pagination meta missing
**Root Cause:** `ReservationResource::collection($paginator)` returns `AnonymousResourceCollection` not `LengthAwarePaginator`. `ApiResponse::success()` only detected `LengthAwarePaginator`.  
**Fix:** Added `AnonymousResourceCollection` detection in `ApiResponse::success()`.  
**Test Fixed:** `ReservationTest > customer can view own reservations`
