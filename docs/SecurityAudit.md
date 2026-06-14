# Security Audit
**Generated:** 2026-06-11  

---

## Summary

The project has a reasonable security foundation (Sanctum, policies, FormRequests) but contains several critical security vulnerabilities that must be resolved before any production deployment or exposure to real users.

---

## CRITICAL Vulnerabilities

### 1. Unauthenticated Group Booking Routes — CRITICAL

**File:** `routes/api.php`, lines 263-272

```php
// These routes are OUTSIDE the auth:sanctum middleware group
Route::prefix('group-bookings')->group(function () {
    Route::post('/', ...GroupBookingController::class, 'store']);
    Route::get('my', ...);
    Route::post('{groupReservation}/confirm', ...);
    Route::post('{groupReservation}/cancel', ...);
});
Route::get('restaurants/{restaurant}/group-bookings', ...);
```

These routes are defined **after** the closing `});` of the `auth:sanctum` middleware group (line 261). Anyone on the internet can create, confirm, or cancel group reservations without being authenticated. This is a complete authentication bypass.

**Fix:** Move group booking routes inside the `auth:sanctum` middleware group.

---

### 2. Webhook with No Signature Verification — CRITICAL

**File:** `app/Http/Controllers/Api/V1/Payment/PaymentController.php`

```php
public function webhook(Request $request): JsonResponse
{
    // In production: verify gateway signature
    $payment = Payment::where('payment_number', $request->payment_number)->firstOrFail();
    $updated = $this->paymentService->confirm($payment, $request->transaction_id ?? '', $request->all());
    ...
}
```

Any attacker can POST to `/api/v1/payments/webhook` with any `payment_number` and the system will mark that payment as PAID, generate an invoice, and potentially unlock features/orders. There is no:
- HMAC signature verification
- IP whitelist for gateway IPs
- Idempotency check
- Rate limiting

This enables free service fraud.

**Fix:** Implement gateway-specific HMAC verification before processing any webhook.

---

### 3. Missing Authorization on Most Controllers — HIGH

Only 4 policies exist: `ReservationPolicy`, `RestaurantPolicy`, `ReviewPolicy`, `OrderPolicy`.

The following controllers have no `$this->authorize()` calls and rely entirely on the `auth:sanctum` middleware (which only checks that a user is logged in, not what they are allowed to do):

| Controller | Gap |
|------------|-----|
| `MenuController` | Any authenticated user can modify any restaurant's menu |
| `OrderController::transition()` | Any user can move any order to any status |
| `PaymentController::refund()` | Any authenticated user can refund any payment |
| `StaffController` | Any user can assign staff to any restaurant |
| `PromotionController` | Any user can create/delete coupons for any restaurant |
| `SubscriptionController` | Any user can cancel any restaurant's subscription |
| `AnalyticsController` | Any user can read any restaurant's financial analytics |
| `DeliveryController::storeZone()` | Any user can add delivery zones to any branch |
| `EventController` | Any user can delete any restaurant's events |
| `WaitingListController::promoteNext()` | Any user can promote waiting list entries |
| `HallController` | Any user can modify any hall |
| `BranchController` | Partially protected via policy but not consistently |

**Fix:** Implement policies for all resource-owning controllers.

---

## HIGH Severity Issues

### 4. Mass Assignment Risk on Direct Model Creation

**File:** `tests/Feature/Payment/PaymentTest.php` (and similar)

```php
$payment = Payment::create([
    'customer_id' => $this->customer->id,
    'status' => PaymentStatus::PAID,  // PAID status set directly
    ...
]);
```

More importantly, `Order::create()` in `OrderService` and `Payment::create()` in `PaymentService` use direct mass assignment. If `$fillable` arrays are not comprehensive, malicious input could set unexpected fields. Inspection shows `$fillable` arrays are defined but they include `status` on some models, meaning a crafted request could set status directly if the controller passes request data without filtering.

**Example:** `OrderController::store()` passes `$data` from request → `OrderService::create()` which calls `Order::create(...)`. The service does filter status to `OrderStatus::PENDING`, but variants of this pattern in other areas may not.

---

### 5. No Rate Limiting

There is no rate limiting on:
- `POST /api/v1/auth/login` — brute force attack vector
- `POST /api/v1/auth/forgot-password` — email flood attack
- `POST /api/v1/auth/register` — account creation flood
- Payment endpoints
- QR scan endpoint

Laravel's built-in `throttle:api` middleware is not applied to any routes in `api.php`.

**Fix:** Apply `throttle:5,1` (5 requests/minute) to auth endpoints at minimum.

---

### 6. Email Verification Not Enforced — MEDIUM

`AuthService::register()` fires `event(new Registered($user))` which triggers Laravel's built-in verification email. However:
- No `EnsureEmailIsVerified` middleware on any route
- No check on login for `email_verified_at`
- Users with unverified emails can make reservations and payments

---

### 7. Soft-deleted Users Can Still Hold Tokens — MEDIUM

`AuthService::deleteAccount()`:
```php
$user->tokens()->delete();
$user->delete();
```

Tokens are deleted but if a token is presented milliseconds before `delete()` completes (race condition), or if tokens somehow survive the soft delete on a cached auth guard, the deleted user's identity could still be used. Standard risk but worth noting.

---

## Validation

### Strengths
- `StoreReservationRequest` — proper date validation (after_or_equal:today), required fields, type casting
- `RegisterRequest` — email unique check, password confirmation, min:8
- `StoreRestaurantRequest` / `UpdateRestaurantRequest` — present and validated

### Gaps
- `PaymentController::initiate()` uses inline `$request->validate()` — no FormRequest class, no reuse
- `OrderController::store()` — no FormRequest; validation is inside `OrderService` which is not a validation boundary
- `MenuController`, `StaffController`, `DeliveryController`, `SubscriptionController`, `EventController`, `AnalyticsController`, `MarketplaceController`, `LoyaltyController`, `PromotionController` — all use inline validation or none at all
- No validation on `webhook()` — gateway payload is passed directly to payment update

---

## Authentication Assessment

| Check | Status |
|-------|--------|
| Sanctum token auth | PASS |
| Role-based access (spatie) | PASS |
| Email verification enforcement | FAIL |
| Rate limiting | FAIL |
| Password minimum length | PASS (min:8) |
| Token rotation on login | PASS (revokes old tokens) |
| Token rotation on password change | PASS |

---

## Injection Risks

- **SQL Injection:** All database queries use Eloquent/Query Builder parameterization. Raw SQL in `MarketplaceService::nearby()` uses bound parameters correctly. No SQL injection risk identified.
- **XSS:** API-only (JSON responses). No Blade rendering of user content.
- **Command Injection:** No `exec()`, `shell_exec()`, or similar calls found.

---

## Overall Security Score: 44/100

**Reason for low score:** Two critical vulnerabilities (unauthenticated group booking routes, unsecured payment webhook) can cause direct financial and data harm in a production system. Broad lack of authorization policies means authenticated users can modify data they do not own. These are not theoretical issues — they are exploitable without sophisticated attack tooling.
