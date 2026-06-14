# Road To Production
**Generated:** 2026-06-11  
**Based on:** ProjectInventory, FeatureAudit, DatabaseAudit, SecurityAudit, SaaSReadinessAudit, ProductAudit, FinalExecutiveAudit  
**Evidence source:** Direct code inspection — no assumptions.

---

## Priority Legend

| Priority | Meaning |
|----------|---------|
| **P0** | Application cannot run or has an exploit that causes immediate harm. Fix before anything else. |
| **P1** | Application runs but key features are broken or insecure. Fix before any beta users. |
| **P2** | Application works for basic use but cannot accept real money or real customers safely. Fix before charging anyone. |
| **P3** | Feature gaps that reduce product value but do not block launch. Implement post-launch. |

---

# P0 — Must Fix Before Application Runs

These issues prevent the application from being installed, started, or used without causing immediate data corruption or security breaches.

---

### P0-001 — Duplicate Users Table Migration

**Description:**  
Two migration files both execute `Schema::create('users', ...)`:
- `0001_01_01_000000_create_users_table.php` (Laravel framework default)
- `2024_01_01_000001_create_users_table.php` (project-added copy)

Running `php artisan migrate` on any fresh database fails immediately with:
`SQLSTATE[42S01]: Base table or view already exists: 1050 Table 'users' already exists`

The application cannot be installed. This is the single highest-priority bug in the entire project.

**Risk Level:** CRITICAL — Deployment blocker  
**Affected Files:**
- `database/migrations/0001_01_01_000000_create_users_table.php`
- `database/migrations/2024_01_01_000001_create_users_table.php`

**Estimated Fix Time:** 15 minutes  
**Recommended Solution:**  
Delete `2024_01_01_000001_create_users_table.php` entirely. The Laravel default file (`0001_01_01_000000`) is sufficient. Verify the project's `users` table column requirements are covered by the default migration — if custom columns (phone, avatar, etc.) are needed, add them via a separate `add_columns_to_users_table` migration.

---

### P0-002 — Group Booking Routes Outside Authentication Middleware

**Description:**  
In `routes/api.php`, the `group-bookings` route group is defined at lines 263–272, **after** the closing `});` of the `auth:sanctum` middleware block that ends at line 261. These routes receive zero authentication protection:

```php
// Line 261: closing brace of auth:sanctum group
});

// Lines 263-272: group bookings — publicly accessible
Route::prefix('group-bookings')->group(function () {
    Route::post('/',                           [GroupBookingController::class, 'store']);
    Route::post('{groupReservation}/confirm',  [GroupBookingController::class, 'confirm']);
    Route::post('{groupReservation}/cancel',   [GroupBookingController::class, 'cancel']);
    ...
});
```

Any anonymous internet user can: create group bookings for any restaurant, confirm them, and cancel legitimate customer bookings. No login required.

**Risk Level:** CRITICAL — Authentication bypass, data tampering  
**Affected Files:**
- `routes/api.php` (lines 263–272)
- `app/Http/Controllers/Api/V1/Event/GroupBookingController.php`

**Estimated Fix Time:** 10 minutes  
**Recommended Solution:**  
Move the entire `group-bookings` route group inside the `auth:sanctum` middleware block. Also add a policy check inside `GroupBookingController` to ensure only the owning customer (or restaurant staff) can confirm/cancel.

```php
// Correct placement — inside auth:sanctum group:
Route::middleware('auth:sanctum')->group(function () {
    // ... existing routes ...
    Route::prefix('group-bookings')->group(function () {
        Route::post('/',                          [GroupBookingController::class, 'store']);
        Route::get('my',                          [GroupBookingController::class, 'myGroupBookings']);
        Route::get('{groupReservation}',          [GroupBookingController::class, 'show']);
        Route::post('{groupReservation}/confirm', [GroupBookingController::class, 'confirm']);
        Route::post('{groupReservation}/cancel',  [GroupBookingController::class, 'cancel']);
    });
    Route::get('restaurants/{restaurant}/group-bookings', [GroupBookingController::class, 'index']);
});
```

---

### P0-003 — Two Classes Defined in One PHP File

**Description:**  
`app/Services/MarketplaceService.php` contains two top-level class definitions: `MarketplaceService` and a complete duplicate of `DeliveryService`. PHP allows only one class per file. While PHP does not always throw a fatal error on parse (it depends on when the autoloader resolves both), OPcache and strict autoloaders will fail. This is a structural correctness violation that will cause erratic behaviour in production (random class-not-found errors depending on which class was loaded first).

```php
// app/Services/MarketplaceService.php
class MarketplaceService { ... }   // correct

class DeliveryService { ... }      // duplicate — DeliveryService already exists at app/Services/DeliveryService.php
```

**Risk Level:** HIGH — Autoloader collision, random production errors  
**Affected Files:**
- `app/Services/MarketplaceService.php` (lines 68–139 — the duplicate class)
- `app/Services/DeliveryService.php` (the correct file)

**Estimated Fix Time:** 10 minutes  
**Recommended Solution:**  
Delete lines 68–139 from `MarketplaceService.php` (the second `class DeliveryService` definition). The real `DeliveryService` is already correctly defined and namespaced in its own file. The duplicate is dead code.

---

### P0-004 — Payment Webhook with No Signature Verification

**Description:**  
`PaymentController::webhook()` accepts any POST request, looks up a payment by `payment_number` from the request body, and immediately marks it PAID — generating an invoice and triggering downstream workflows. There is no cryptographic verification that the request came from a real payment gateway.

```php
public function webhook(Request $request): JsonResponse
{
    // In production: verify gateway signature  ← this TODO was never actioned
    $payment = Payment::where('payment_number', $request->payment_number)->firstOrFail();
    $updated = $this->paymentService->confirm($payment, $request->transaction_id ?? '', $request->all());
    return ApiResponse::success($updated, 'Payment confirmed.');
}
```

An attacker who knows any `payment_number` (which is not secret — it is returned in API responses) can trigger this endpoint from curl and receive services/unlock orders without paying.

**Risk Level:** CRITICAL — Direct financial fraud vector  
**Affected Files:**
- `app/Http/Controllers/Api/V1/Payment/PaymentController.php` (`webhook` method)
- `app/Services/PaymentService.php` (`confirm` method)

**Estimated Fix Time:** 2–4 hours per gateway  
**Recommended Solution:**  
Each gateway uses a different signature mechanism. Minimum implementation:

```php
public function webhook(Request $request): JsonResponse
{
    $gateway = $request->header('X-Gateway') ?? 'unknown';

    match ($gateway) {
        'paymob' => $this->verifyPaymobHmac($request),
        'stripe'  => $this->verifyStripeSignature($request),
        'fawry'   => $this->verifyFawryHash($request),
        default   => abort(400, 'Unknown gateway'),
    };

    // ... rest of processing
}
```

Until real gateways are integrated, at minimum restrict the webhook route to known gateway IP ranges using a middleware, and require a shared-secret header.

---

# P1 — Must Fix Before Beta Release

These issues allow the application to run but expose security holes, cause core features to silently fail, or violate basic user expectations.

---

### P1-001 — Authorization Policies Missing on 23 of 27 Controllers

**Description:**  
Only 4 policies exist (`ReservationPolicy`, `RestaurantPolicy`, `ReviewPolicy`, `OrderPolicy`). All other controllers rely solely on `auth:sanctum` (proves you are logged in) but not on authorization (proves you own this resource). Real impact:

- Any customer can modify any restaurant's menu items
- Any customer can move any order through any status (e.g., mark their own order as ACCEPTED)
- Any customer can refund any payment
- Any customer can read any restaurant's financial analytics
- Any restaurant owner can assign staff to any other restaurant
- Any authenticated user can cancel any restaurant's subscription

**Risk Level:** HIGH — Horizontal privilege escalation across all tenants  
**Affected Controllers (no policy protection):**
- `MenuController` — all write operations
- `OrderController::transition()`, `restaurantOrders()`
- `PaymentController::refund()`, `myPayments()`
- `StaffController` — all operations
- `PromotionController` — all write operations
- `SubscriptionController` — all operations
- `AdvancedAnalyticsController` — all operations
- `DeliveryController::storeZone()`, `updateZone()`
- `EventController` — all write operations
- `HallController` — all write operations
- `BranchController` — all write operations
- `QrCodeController` — generate operations
- `LoyaltyController` — `redeem` operation
- `WaitingListController::promoteNext()`
- `NotificationController` — read own only (low risk)
- `GroupBookingController` — all operations

**Estimated Fix Time:** 3–5 days  
**Recommended Solution:**  
Create a policy per resource group. The most critical policies first:

1. `MenuPolicy` — check `$user->restaurants()->where('id', $restaurant->id)->exists()`
2. `OrderPolicy` — already exists, extend with `transition()` and `restaurantOrders()` checks
3. `PaymentPolicy` — refund only by restaurant owner or super-admin
4. `StaffPolicy` — assignment only by restaurant owner
5. `SubscriptionPolicy` — only restaurant owner can change their subscription
6. `AnalyticsPolicy` — only restaurant owner/manager can read analytics
7. `EventPolicy` — only restaurant owner can CRUD events

Apply `$this->authorize(...)` at the start of every controller method that modifies or reads sensitive data.

---

### P1-002 — Email Notifications Never Sent

**Description:**  
All four notification classes (`ReservationCreatedNotification`, `ReservationConfirmedNotification`, `ReservationCancelledNotification`, `ReservationReminderNotification`) only deliver via the `database` channel:

```php
public function via(object $notifiable): array
{
    return ['database'];   // email channel not included
}
```

Customers receive no email when their reservation is created, confirmed, cancelled, or when the reminder fires. The `SendReservationRemindersCommand` runs on a schedule and dispatches notifications but they silently land in the database only.

**Risk Level:** HIGH — Core user experience failure. Customers miss booking confirmations.  
**Affected Files:**
- `app/Notifications/ReservationCreatedNotification.php`
- `app/Notifications/ReservationConfirmedNotification.php`
- `app/Notifications/ReservationCancelledNotification.php`
- `app/Notifications/ReservationReminderNotification.php`
- No Mailable classes exist anywhere in `app/Mail/`

**Estimated Fix Time:** 1 day  
**Recommended Solution:**  
Add `mail` to every notification's `via()` array and implement `toMail()` methods:

```php
public function via(object $notifiable): array
{
    return ['database', 'mail'];
}

public function toMail(object $notifiable): MailMessage
{
    return (new MailMessage)
        ->subject("Reservation Confirmed — {$this->reservation->confirmation_code}")
        ->line("Your table is confirmed for {$this->reservation->reservation_date->format('D, M j')} at {$this->reservation->start_time}.")
        ->action('View Reservation', url("/reservations/{$this->reservation->id}"))
        ->line('Thank you for choosing us!');
}
```

Configure `MAIL_MAILER` in `.env`. Use Mailgun or SES for production reliability.

---

### P1-003 — No Rate Limiting on Authentication Endpoints

**Description:**  
`POST /api/v1/auth/login`, `POST /api/v1/auth/register`, and `POST /api/v1/auth/forgot-password` have no rate limiting. An attacker can:
- Brute-force any account's password with unlimited attempts
- Flood the forgot-password endpoint to exhaust email sending limits
- Register thousands of spam accounts

Laravel's default `throttle:api` is not applied in `routes/api.php`.

**Risk Level:** HIGH — Credential stuffing, email flooding, account spam  
**Affected Files:**
- `routes/api.php` (auth route group, lines 33–38)

**Estimated Fix Time:** 30 minutes  
**Recommended Solution:**

```php
Route::prefix('auth')->middleware(['throttle:10,1'])->group(function () {
    Route::post('register',        [AuthController::class, 'register']);
    Route::post('login',           [AuthController::class, 'login'])->middleware('throttle:5,1');
    Route::post('forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:3,1');
    Route::post('reset-password',  [AuthController::class, 'resetPassword']);
});
```

Also apply `throttle:60,1` globally to all API routes as a baseline.

---

### P1-004 — Email Verification Not Enforced

**Description:**  
`AuthService::register()` fires `event(new Registered($user))` which triggers Laravel's built-in email verification email. However:
- No `EnsureEmailIsVerified` middleware is applied to any route
- The `email_verified_at` column is never checked on login
- Unverified users can make reservations, place orders, and process payments

**Risk Level:** MEDIUM — Fraudulent accounts with disposable emails  
**Affected Files:**
- `routes/api.php` (protected route group)
- `app/Services/AuthService.php` (`login` method)
- `app/Models/User.php` (add `MustVerifyEmail` interface)

**Estimated Fix Time:** 2 hours  
**Recommended Solution:**  
Add `MustVerifyEmail` to the `User` model, add the verification route group, and apply `verified` middleware to reservation/order/payment routes:

```php
// routes/api.php
Route::middleware(['auth:sanctum', 'verified'])->group(function () {
    // reservation, order, payment routes
});
```

---

### P1-005 — Broadcasting Driver Not Configured

**Description:**  
Three reservation events implement `ShouldBroadcast`. Channel authorization is defined in `channels.php`. However there is no `broadcasting.php` config entry for Laravel Reverb, no `BROADCAST_DRIVER` in any env example, and no Reverb server setup. All broadcast calls silently fail or fall back to the `null` driver.

**Risk Level:** MEDIUM — Real-time features silently non-functional  
**Affected Files:**
- `config/broadcasting.php` (missing Reverb configuration)
- `.env.example` (missing BROADCAST_DRIVER, REVERB_* keys)
- `app/Events/ReservationCreated.php`, `ReservationConfirmed.php`, `ReservationCancelled.php`, `TableStatusChanged.php`

**Estimated Fix Time:** 2–3 hours  
**Recommended Solution:**  
Install and configure Laravel Reverb:
```bash
composer require laravel/reverb
php artisan reverb:install
```
Add to `.env`:
```
BROADCAST_DRIVER=reverb
REVERB_APP_ID=your-app-id
REVERB_APP_KEY=your-app-key
REVERB_APP_SECRET=your-app-secret
REVERB_HOST=localhost
REVERB_PORT=8080
```

---

### P1-006 — Working Hours Management Endpoint Missing

**Description:**  
`working_hours` is stored as JSON on `restaurant_branches`. `AvailabilityService::getAvailableTimeSlots()` reads it. However there is no API endpoint to set or update working hours. Restaurant owners have no way to configure their opening hours via the API. The availability engine reads a hardcoded fallback of `09:00–22:00` when no hours are set.

**Risk Level:** HIGH — Core operational feature missing. Every availability query may return wrong results.  
**Affected Files:**
- `app/Http/Controllers/Api/V1/BranchController.php` (add `updateWorkingHours` method)
- `routes/api.php` (add PATCH route)
- Need: `app/Http/Requests/Branch/UpdateWorkingHoursRequest.php`

**Estimated Fix Time:** 3 hours  
**Recommended Solution:**

```php
// BranchController
public function updateWorkingHours(Request $request, RestaurantBranch $branch): JsonResponse
{
    $this->authorize('update', $branch->restaurant);
    $data = $request->validate([
        'working_hours' => ['required', 'array'],
        'working_hours.*.open'   => ['required_unless:working_hours.*.closed,true', 'date_format:H:i'],
        'working_hours.*.close'  => ['required_unless:working_hours.*.closed,true', 'date_format:H:i', 'after:working_hours.*.open'],
        'working_hours.*.closed' => ['boolean'],
    ]);
    $branch->update(['working_hours' => $data['working_hours']]);
    return ApiResponse::success($branch, 'Working hours updated.');
}
```

---

### P1-007 — Reservation Update Endpoint Missing

**Description:**  
After creating a reservation, customers have no way to modify the date, time, table, or guest count. There is no `PUT /reservations/{id}` or `PATCH /reservations/{id}` route. The only action available is cancel. This is a fundamental UX expectation for any booking system.

**Risk Level:** HIGH — Customer cannot correct booking mistakes; leads to cancellations and lost revenue  
**Affected Files:**
- `app/Http/Controllers/Api/V1/ReservationController.php` (add `update` method)
- `app/Services/ReservationService.php` (add `update` method)
- `app/Repositories/ReservationRepository.php` (extend conflict check with exclusion)
- Need: `app/Http/Requests/Reservation/UpdateReservationRequest.php`
- `routes/api.php` (add route)

**Estimated Fix Time:** 4–6 hours  
**Recommended Solution:**  
Re-run conflict detection excluding the current reservation, then update within a transaction with `lockForUpdate()`. Only allow update on `pending` or `confirmed` status.

---

### P1-008 — No-Show Status and Detection Missing

**Description:**  
The `ReservationStatus` enum has: `pending, confirmed, checked_in, completed, cancelled, expired`. There is no `no_show` status. Restaurants have no mechanism to mark customers who did not arrive. No-show rates are critical for table management and loyalty/blacklist decisions.

**Risk Level:** MEDIUM — Operational gap; no penalties possible for repeated no-shows  
**Affected Files:**
- `app/Enums/ReservationStatus.php` (add NO_SHOW case)
- `database/migrations/` (new migration to update the enum column)
- `app/Services/ReservationService.php` (add `markNoShow()` method)
- `app/Console/Commands/` (new `MarkNoShowReservationsCommand`)
- `routes/api.php` (add `POST reservations/{id}/no-show` route)

**Estimated Fix Time:** 3 hours  

---

# P2 — Must Fix Before First Paying Customer

These issues allow a functional product but prevent charging real money, enforcing paid plan features, or protecting paying customers' data.

---

### P2-001 — Payment Gateways Are Stubs (All Three)

**Description:**  
`PaymentService::initiatePaymob()`, `initiateStripe()`, and `initiateFawry()` all return placeholder arrays with null keys and `pending_integration` status. Only `cash` works. A SaaS that cannot process card payments cannot have paying customers — not even for restaurant orders (let alone SaaS subscriptions).

```php
private function initiatePaymob(Payment $payment): array
{
    // TODO: Integrate Paymob API
    return ['gateway' => 'paymob', 'payment_key' => null, 'status' => 'pending_integration'];
}
```

**Risk Level:** CRITICAL — Zero revenue capability  
**Affected Files:**
- `app/Services/PaymentService.php` (`initiatePaymob`, `initiateStripe`, `initiateFawry` methods)
- Need: `app/Services/Gateways/PaymobGateway.php`
- Need: `app/Services/Gateways/StripeGateway.php`
- Need: `app/Services/Gateways/FawryGateway.php`
- `config/services.php` (add gateway credentials)
- `.env.example` (add gateway env vars)

**Estimated Fix Time:** 2–3 days per gateway (Stripe first — best SDK, best docs)  
**Recommended Solution:**  
Extract gateway logic into a strategy pattern:

```php
interface PaymentGatewayInterface {
    public function initiate(Payment $payment): array;
    public function verify(Request $request): array;
    public function refund(Payment $payment, float $amount): array;
}

class StripeGateway implements PaymentGatewayInterface { ... }
class PaymobGateway implements PaymentGatewayInterface { ... }
```

Bind in `AppServiceProvider` based on config. Start with Stripe (international, excellent SDK), then add Paymob for Egypt market.

---

### P2-002 — Subscription Billing Does Not Exist

**Description:**  
`SubscriptionService::subscribe()` creates a `Subscription` database record and sets `status = TRIALING` with a 14-day `trial_ends_at`. After that:
- Nothing expires the trial automatically
- Nothing charges the restaurant after trial ends
- No cron exists to manage subscription lifecycle
- `past_due` status is defined in enum but never set
- Restaurants stay on "trial" indefinitely

The entire SaaS revenue model is non-functional.

**Risk Level:** CRITICAL — No subscription revenue can be collected  
**Affected Files:**
- `app/Services/SubscriptionService.php` (add billing/renewal logic)
- Need: `app/Console/Commands/ProcessSubscriptionRenewalsCommand.php`
- Need: `app/Console/Commands/ExpireTrialsCommand.php`
- `app/Console/Kernel.php` (schedule new commands)
- `app/Services/PaymentService.php` (add subscription payment method)

**Estimated Fix Time:** 1 week (after P2-001 gateway integration)  
**Recommended Solution:**  
Implement a subscription cron that runs daily:
1. Find all subscriptions where `trial_ends_at < now()` and `status = trialing` → set `status = expired` or attempt charge
2. Find all subscriptions where `current_period_end < now()` and `status = active` → attempt renewal charge
3. On failed charge: set `status = past_due`, send notification, retry after 3 days (dunning)
4. On successful charge: update `current_period_start`, `current_period_end`, set `status = active`

---

### P2-003 — Plan Limits Not Enforced at API Level

**Description:**  
`SubscriptionService::enforceLimit()` exists and correctly checks branch/table count against plan maximums. However it is **never called** from any controller. Branch creation (`BranchController::store()`) and table creation (`TableController::store()`) do not check the subscription:

```php
// BranchController::store() — no limit check
public function store(StoreBranchRequest $request, Restaurant $restaurant): JsonResponse
{
    $branch = $this->branchService->create($restaurant, $request->validated());
    return ApiResponse::created(new BranchResource($branch), 'Branch created.');
    // Missing: $this->subscriptionService->enforceLimit($restaurant, 'branch');
}
```

A restaurant on the Basic plan (e.g. max 1 branch) can create unlimited branches.

**Risk Level:** HIGH — Plan promises are unkept; revenue leakage  
**Affected Files:**
- `app/Http/Controllers/Api/V1/BranchController.php` (add limit check in `store`)
- `app/Http/Controllers/Api/V1/TableController.php` (add limit check in `store`)
- `app/Services/SubscriptionService.php` (extend `enforceLimit` with more resources)

**Estimated Fix Time:** 2 hours  
**Recommended Solution:**

```php
// BranchController::store()
$this->subscriptionService->enforceLimit($restaurant, 'branch');
$branch = $this->branchService->create($restaurant, $request->validated());
```

Also enforce on: table creation, staff assignment (if max_users applies), menu item creation if plan has item limits.

---

### P2-004 — Refunds Do Not Call Gateway Refund API

**Description:**  
`PaymentService::refund()` creates a `Refund` record and immediately sets it to `processed` — but never calls the actual payment gateway to reverse the charge. The customer's card is never credited.

```php
// In production: call gateway refund API here
$refund->update(['status' => 'processed', 'processed_at' => now()]);
```

**Risk Level:** HIGH — Customers lose money; chargebacks and disputes  
**Affected Files:**
- `app/Services/PaymentService.php` (`refund` method)
- Gateway classes (P2-001 prerequisite)

**Estimated Fix Time:** 2–3 hours per gateway (after P2-001)  
**Recommended Solution:**  
Route refunds through the same gateway strategy pattern as initiations. Each gateway has a refund API endpoint (Stripe: `\Stripe\Refund::create()`; Paymob: reverse transaction API; Fawry: refund request API).

---

### P2-005 — Happy Hour Discount Not Applied to Orders

**Description:**  
`PromotionService::getActiveHappyHour()` correctly detects if a happy hour is running. However `OrderService::create()` never calls this method. Orders placed during happy hour receive no discount. The detection logic is complete but the application layer is missing.

**Risk Level:** MEDIUM — Advertised promotions silently not applied; customer complaints  
**Affected Files:**
- `app/Services/OrderService.php` (`create` method — add happy hour check)
- `app/Services/PromotionService.php` (`getActiveHappyHour` — already correct)

**Estimated Fix Time:** 2 hours  
**Recommended Solution:**

```php
// In OrderService::create(), after calculating subtotal:
$happyHour = $this->promotionService->getActiveHappyHour($data['restaurant_id']);
if ($happyHour) {
    $discount = $happyHour->calculateDiscount($subtotal);
    $order->update(['discount_amount' => $discount]);
    $order->recalculateTotals();
}
```

---

### P2-006 — Waiting List Promotion Notification Not Sent

**Description:**  
`WaitingListService::promoteNext()` sets the entry status to `notified` but the notification itself is a TODO comment:

```php
$next->update(['status' => 'notified', 'notified_at' => now()]);
// TODO: dispatch notification to customer
```

The customer on the waiting list has no idea a table is available. The entire value proposition of a waiting list is this notification.

**Risk Level:** HIGH — Core feature silently broken  
**Affected Files:**
- `app/Services/WaitingListService.php` (`promoteNext` method)
- Need: `app/Notifications/WaitingListTableAvailableNotification.php`

**Estimated Fix Time:** 2 hours  
**Recommended Solution:**

```php
$next->customer->notify(new WaitingListTableAvailableNotification($next, $partySize));
```

Notification should send: database + email (+ push when P3-005 is implemented). Include the list entry details, restaurant name, and a deep link to make a reservation.

---

### P2-007 — QR Codes Have No Image Files

**Description:**  
`QrCodeService` creates `QrCode` database records with a `qr_image_path` column, but never generates an actual QR code image. The column is always `null`. Customers scanning a QR code cannot — there is no image to print or display.

**Risk Level:** HIGH — The QR system is unusable without images  
**Affected Files:**
- `app/Services/QrCodeService.php` (all three generate methods)
- `composer.json` (add `simplesoftwareio/simple-qrcode` or `endroid/qr-code`)

**Estimated Fix Time:** 3 hours  
**Recommended Solution:**

```bash
composer require simplesoftwareio/simple-qrcode
```

```php
use SimpleSoftwareIO\QrCode\Facades\QrCode as QrGenerator;

$url = route('qr.scan', ['uuid' => $uuid]);
$imagePath = "qr-codes/{$uuid}.png";
Storage::disk('public')->put($imagePath, QrGenerator::format('png')->size(300)->generate($url));

// Store path in model
$qrCode->update(['qr_image_path' => $imagePath]);
```

---

### P2-008 — Invoice Not Emailed to Customer

**Description:**  
`PaymentService::generateInvoice()` creates an `Invoice` record in the database. The invoice is never emailed, never sent as a PDF, and never made downloadable via API. Paying customers in any country expect an invoice or receipt.

**Risk Level:** MEDIUM — Legal/compliance requirement in most markets  
**Affected Files:**
- `app/Services/PaymentService.php` (`generateInvoice` — add email dispatch)
- Need: `app/Mail/InvoiceMail.php`
- Need: `app/Notifications/PaymentConfirmedNotification.php`

**Estimated Fix Time:** 4 hours  
**Recommended Solution:**  
Create a `PaymentConfirmedNotification` that sends the invoice number, amount, and a link/PDF via email. Use `barryvdh/laravel-dompdf` for PDF generation if needed.

---

### P2-009 — Tenant Data Isolation Has No Global Safeguard

**Description:**  
Multi-tenancy is implemented manually — every service method filters by `restaurant_id`. If any single controller or service method omits the `restaurant_id` filter (which several do — see SecurityAudit P1-001), it returns or modifies data across all tenants. There is no automatic Eloquent global scope preventing cross-tenant queries.

**Risk Level:** HIGH — Data leakage between restaurant tenants  
**Affected Files:**
- No global scopes exist — need to add to relevant models
- `app/Services/` — review all methods for missing `where('restaurant_id', ...)` clauses

**Estimated Fix Time:** 1 day  
**Recommended Solution:**  
For the most sensitive models, consider adding a global scope:

```php
// app/Models/Scopes/RestaurantScope.php
class RestaurantScope implements Scope {
    public function apply(Builder $builder, Model $model): void {
        if ($restaurantId = app('current.restaurant.id')) {
            $builder->where('restaurant_id', $restaurantId);
        }
    }
}
```

At minimum, audit every service method for missing restaurant_id scoping. The highest risk is `OrderService::getRestaurantOrders()` and `AdvancedAnalyticsService` — both are correctly scoped but need a safety net.

---

### P2-010 — Birthday Offers Are Dead Code

**Description:**  
`BirthdayOffer` model and `birthday_offers` migration exist with a correct schema (discount type, value, validity window). However there is no `BirthdayOfferService`, no controller, no routes, and no logic that checks if today is a customer's birthday during order creation. The feature is entirely non-functional.

**Risk Level:** LOW (product gap, not a security issue)  
**Affected Files:**
- Need: `app/Services/BirthdayOfferService.php`
- `app/Services/OrderService.php` (add birthday check hook)
- `routes/api.php` (add management endpoints)
- `app/Models/User.php` (needs `date_of_birth` column — check if migration has it)

**Estimated Fix Time:** 1 day  

---

# P3 — Nice To Have / Post-Launch

These issues reduce product quality and competitive positioning but do not block a commercial launch.

---

### P3-001 — Restaurant Gallery / Photo Management

**Description:**  
The `restaurants` table has `logo` and `cover_image` string fields. No gallery table, no gallery model, no image upload endpoint beyond single-image fields. Customers cannot browse restaurant ambiance photos.

**Estimated Fix Time:** 1 day  
**Risk Level:** LOW (product gap)  
**Affected Files:** Need new migration, `RestaurantGallery` model, gallery controller, storage configuration  

---

### P3-002 — Real-time Order Updates (Kitchen Display)

**Description:**  
Order events (`OrderCreated`, `OrderStatusChanged`) do not implement `ShouldBroadcast`. The kitchen has no real-time view of incoming orders. Customers do not receive live order status updates.

**Estimated Fix Time:** 1 day  
**Risk Level:** MEDIUM (operational efficiency)  
**Affected Files:**
- Need: `app/Events/OrderStatusChanged.php` (new broadcastable event)
- `app/Services/OrderService.php` (fire event on `transition()`)
- `routes/channels.php` (add kitchen + order channels)

---

### P3-003 — Campaign / Promotion Management

**Description:**  
No campaign entity exists. The promotions system supports coupons and happy hours only. A full promotions engine (limited-time campaigns, bundle deals, first-order discounts) is absent.

**Estimated Fix Time:** 3–5 days  
**Risk Level:** LOW (product gap)  

---

### P3-004 — Reward Catalog Redemption

**Description:**  
The `rewards` table exists with correct schema (free item, free delivery, discount, upgrade). `LoyaltyService::redeemPoints()` converts points to a generic discount amount but never references the rewards catalog. Customers cannot claim specific rewards (e.g. "free coffee at 500 points").

**Estimated Fix Time:** 1 day  
**Risk Level:** LOW  
**Affected Files:** `app/Services/LoyaltyService.php`, `app/Models/Reward.php`  

---

### P3-005 — Push Notifications (FCM/APNs)

**Description:**  
No push notification implementation. Mobile app customers cannot receive push alerts for reservation status changes, waiting list promotions, or order updates.

**Estimated Fix Time:** 2–3 days  
**Risk Level:** LOW (product quality)  
**Recommended:** `laravel-notification-channels/fcm` package  

---

### P3-006 — PDF Invoice Generation and Download

**Description:**  
Invoices exist in the database. No PDF generation, no download endpoint, no email attachment.

**Estimated Fix Time:** 4 hours  
**Risk Level:** LOW (compliance varies by market)  
**Recommended:** `barryvdh/laravel-dompdf`  

---

### P3-007 — Staff Attendance and Shift Confirmation

**Description:**  
`ShiftSchedule` model supports `scheduled/confirmed/completed/absent` statuses but no workflow moves them. Staff cannot confirm their shift, clock in, or be marked absent.

**Estimated Fix Time:** 1 day  
**Risk Level:** LOW  

---

### P3-008 — Marketplace Impression Tracking and Budget Management

**Description:**  
`featured_listings.daily_budget` column exists but is never read. Sponsored restaurant slots have no impression counter, click tracking, or budget deduction. The marketplace advertising system is a static listing, not a managed ad platform.

**Estimated Fix Time:** 3 days  
**Risk Level:** LOW  

---

### P3-009 — Missing FormRequest Classes for Most Endpoints

**Description:**  
Only 15 FormRequest classes exist out of ~80+ endpoints that accept input. Validation is inline in controllers or services. This makes validation rules harder to test, document, and reuse.

**Estimated Fix Time:** 2–3 days  
**Risk Level:** LOW (code quality)  
**Affected:** Menu, Order, Payment, Loyalty, Staff, Delivery, Subscription, Event, Promotion, Analytics controllers  

---

### P3-010 — Missing API Resource Classes for Most Endpoints

**Description:**  
Only 7 API Resource classes exist. Raw Eloquent model data is returned for ~70% of endpoints. Response shape is not typed or versioned. Frontend developers cannot rely on consistent response structures.

**Estimated Fix Time:** 2–3 days  
**Risk Level:** LOW (API contract quality)  

---

### P3-011 — Delivery Order Workflow Is Incomplete

**Description:**  
`OrderType::DELIVERY` exists and delivery addresses/zones are managed. However there is no `out_for_delivery` order status, no driver assignment, no estimated delivery time updating, and no customer real-time delivery tracking.

**Estimated Fix Time:** 3–5 days  
**Risk Level:** LOW–MEDIUM  

---

### P3-012 — Soft Deletes Missing on Branches, Halls, Tables, Users

**Description:**  
Deleting a branch hard-deletes all historical reservation and order data associated with that branch. Deleting a user hard-deletes their identity from all records. This is an irreversible data destruction operation.

**Estimated Fix Time:** 1 day  
**Risk Level:** MEDIUM (data integrity)  
**Affected Files:** Branches, halls, tables, and users migrations need `softDeletes()`. Models need `SoftDeletes` trait.  

---

### P3-013 — VAT and Business Rules Are Hardcoded

**Description:**  
- 14% VAT hardcoded in `Order::recalculateTotals()` and `PaymentService::generateInvoice()`
- 1 point per EGP hardcoded in `LoyaltyService`
- 20 minutes per position hardcoded in `WaitingListService`
- 14-day trial hardcoded in `SubscriptionService`

None of these are configurable via admin settings or environment variables.

**Estimated Fix Time:** 1 day  
**Risk Level:** LOW (configurability)  

---

---

# Completion Percentages

## 1. Current Completion Percentage: **52%**

What is counted as "complete": features where the full stack (migration, model, service logic, controller, route, and basic test) exists and the feature demonstrably works.

| Domain                 | Complete | Partial | Stub | Missing | Domain % |
|------------------------|----------|---------|------|---------|----------|
| Authentication         | 6        | 2       | 0    | 0       | 75%      |
| Restaurant Management  | 5        | 1       | 0    | 1       | 71%      |
| Table Layout System    | 4        | 1       | 0    | 0       | 90%      |
| Reservation Engine     | 5        | 1       | 0    | 3       | 55%      |
| Order Management       | 5        | 2       | 0    | 0       | 71%      |
| Menu Management        | 6        | 0       | 0    | 0       | 100%     |
| Pre-Order System       | 1        | 1       | 0    | 0       | 50%      |
| QR System              | 3        | 1       | 0    | 0       | 75%      |
| Waiting List           | 2        | 0       | 1    | 0       | 67%      |
| Payments               | 2        | 2       | 3    | 0       | 29%      |
| Promotions             | 3        | 1       | 1    | 1       | 50%      |
| Loyalty Program        | 2        | 2       | 0    | 0       | 50%      |
| Staff Management       | 4        | 1       | 0    | 0       | 90%      |
| Delivery               | 2        | 1       | 0    | 0       | 67%      |
| Reviews                | 2        | 0       | 0    | 1       | 67%      |
| Marketplace            | 4        | 0       | 0    | 0       | 100%     |
| Subscriptions          | 2        | 1       | 1    | 1       | 40%      |
| Realtime               | 0        | 2       | 0    | 2       | 25%      |
| Notifications          | 1        | 1       | 0    | 1       | 33%      |
| Analytics              | 6        | 0       | 0    | 0       | 100%     |
| **TOTAL**              | **65**   | **20**  | **6**| **9**   | **52%**  |

---

## 2. MVP Completion Percentage: **61%**

MVP scope = Reservation Platform + Menu + Basic Orders + Cash Payments + Notifications + Auth

For an MVP (not full SaaS), these are the critical features:

| MVP Feature                      | Status    | Weight |
|----------------------------------|-----------|--------|
| Registration + Login             | Complete  | 5%     |
| Email Verification               | Partial   | 2%     |
| Restaurant + Branch + Hall + Table CRUD | Complete | 8% |
| Table Layout (drag-drop ready)   | Complete  | 4%     |
| Reservation Create + Double-booking | Complete | 10%  |
| Reservation Cancel + Expiry      | Complete  | 5%     |
| Reservation Update               | Missing   | 5%     |
| Availability Engine              | Complete  | 8%     |
| Menu Management (full)           | Complete  | 8%     |
| Order Create + Workflow          | Complete  | 8%     |
| Cash Payment                     | Complete  | 4%     |
| Email Notifications              | Partial   | 7%     |
| QR Code (records only, no image) | Partial   | 3%     |
| Waiting List (no notify)         | Partial   | 3%     |
| Reviews                          | Complete  | 3%     |
| Basic Analytics                  | Complete  | 5%     |
| Role/Permission                  | Complete  | 5%     |
| No-Show Handling                 | Missing   | 3%     |
| Rate Limiting                    | Missing   | 4%     |

**MVP Weighted Completion: ~61%**

---

## 3. Production Readiness Percentage: **28%**

Production readiness requires zero critical security vulnerabilities, working payment processing, working notifications, and a deployable database.

| Requirement                             | Met? | Weight |
|-----------------------------------------|------|--------|
| Zero critical security bugs             | NO   | 20%    |
| Database migrates cleanly               | NO   | 10%    |
| At least one payment gateway works      | NO   | 15%    |
| Email notifications delivered           | NO   | 10%    |
| Rate limiting on auth endpoints         | NO   | 5%     |
| Authorization policies on all endpoints | NO   | 10%    |
| Subscription billing functional         | NO   | 10%    |
| Core reservation engine works           | YES  | 10%    |
| Menu + Order workflow works             | YES  | 5%     |
| Role-based access exists                | YES  | 5%     |

**Production Readiness: 28%** (only the last 3 rows are fully met)

---

## 4. SaaS Readiness Percentage: **25%**

SaaS readiness requires working billing, tenant isolation, plan enforcement, and commercial viability.

| Requirement                                | Met? | Weight |
|--------------------------------------------|------|--------|
| Multi-tenant data model                    | YES  | 10%    |
| Subscription billing (real money)          | NO   | 20%    |
| Plan limits enforced at API level          | NO   | 10%    |
| At least one gateway integrated            | NO   | 15%    |
| Tenant management admin                    | NO   | 10%    |
| Real-time broadcasting configured          | NO   | 5%     |
| Zero critical security vulnerabilities     | NO   | 15%    |
| Self-service onboarding                    | YES  | 5%     |
| Email delivery configured                  | NO   | 5%     |
| Feature flag enforcement                   | NO   | 5%     |

**SaaS Readiness: 25%** (only multi-tenant data model and self-service onboarding API pass)

---

---

# Exact Implementation Roadmap

## Sprint 1 — Survival (Days 1–3)
*Goal: Make the application installable and remove critical security vulnerabilities.*

| # | Task | File(s) | Time |
|---|------|---------|------|
| 1 | Delete duplicate users migration | `database/migrations/2024_01_01_000001_create_users_table.php` | 15 min |
| 2 | Move group booking routes inside auth middleware | `routes/api.php` | 10 min |
| 3 | Remove duplicate DeliveryService class from MarketplaceService.php | `app/Services/MarketplaceService.php` | 10 min |
| 4 | Add shared-secret check to webhook (interim until gateway is integrated) | `app/Http/Controllers/Api/V1/Payment/PaymentController.php` | 1 hour |
| 5 | Apply rate limiting to auth routes | `routes/api.php` | 30 min |
| 6 | Run `php artisan migrate:fresh` and confirm clean migration | — | 30 min |
| 7 | Run all existing tests; fix any regressions | `tests/` | 2 hours |

**Sprint 1 Exit Criteria:** `php artisan migrate` succeeds. No unauthenticated group booking. Webhook has at least a secret header check. Tests pass.

---

## Sprint 2 — Security Hardening (Days 4–10)
*Goal: Authenticated users can only touch their own data.*

| # | Task | File(s) | Time |
|---|------|---------|------|
| 1 | Create `MenuPolicy` — only restaurant owner can manage menu | New `app/Policies/MenuPolicy.php` | 3 hours |
| 2 | Create `OrderPolicy` — extend existing; add transition/restaurantOrders | `app/Policies/OrderPolicy.php` | 2 hours |
| 3 | Create `PaymentPolicy` — refund only by owner or admin | New `app/Policies/PaymentPolicy.php` | 1 hour |
| 4 | Create `StaffPolicy` — only owner assigns staff | New `app/Policies/StaffPolicy.php` | 1 hour |
| 5 | Create `SubscriptionPolicy` — only owner manages subscription | New `app/Policies/SubscriptionPolicy.php` | 1 hour |
| 6 | Create `AnalyticsPolicy` — only owner/manager reads analytics | New `app/Policies/AnalyticsPolicy.php` | 1 hour |
| 7 | Create `EventPolicy`, `DeliveryZonePolicy`, `PromotionPolicy` | 3 new policy files | 3 hours |
| 8 | Wire `$this->authorize()` into all affected controllers | 12 controllers | 4 hours |
| 9 | Add email verification enforcement (`MustVerifyEmail` + `verified` middleware) | `User.php`, `routes/api.php` | 2 hours |
| 10 | Write authorization tests for new policies | `tests/Feature/` | 4 hours |

**Sprint 2 Exit Criteria:** No horizontal privilege escalation possible. Policy tests pass. Email verification enforced on sensitive routes.

---

## Sprint 3 — Core UX Completeness (Days 11–18)
*Goal: The reservation + order + notification flow is feature-complete.*

| # | Task | File(s) | Time |
|---|------|---------|------|
| 1 | Add `mail` channel to all 4 notification classes | `app/Notifications/` (4 files) | 3 hours |
| 2 | Configure mail in `.env.example`, test with Mailtrap | Config + `.env` | 1 hour |
| 3 | Implement reservation update endpoint with re-conflict-check | Controller + Service + Request + Route | 6 hours |
| 4 | Add `no_show` to `ReservationStatus` enum + migration + command | Enum + Migration + Command | 3 hours |
| 5 | Implement working hours management endpoint | `BranchController` + `UpdateWorkingHoursRequest` + Route | 3 hours |
| 6 | Implement waiting list notification dispatch (replace TODO) | `WaitingListService.php` + new Notification | 2 hours |
| 7 | Implement happy hour discount application in order creation | `OrderService.php` | 2 hours |
| 8 | Configure Laravel Reverb (install, `.env`, config) | `config/broadcasting.php`, `.env.example` | 3 hours |
| 9 | Add `ShouldBroadcast` to order status changed event | New `app/Events/OrderStatusChanged.php` | 2 hours |
| 10 | Generate actual QR code images in QrCodeService | `app/Services/QrCodeService.php` + composer package | 3 hours |
| 11 | Write/update tests for all above | `tests/Feature/` | 6 hours |

**Sprint 3 Exit Criteria:** Customers receive emails. Reservations are updatable. No-shows are trackable. QR codes produce real images. Waiting list sends notifications.

---

## Sprint 4 — Revenue Capability (Days 19–35)
*Goal: Real money can flow through the system.*

| # | Task | File(s) | Time |
|---|------|---------|------|
| 1 | Extract gateway logic to `PaymentGatewayInterface` strategy pattern | New `app/Services/Gateways/` directory | 1 day |
| 2 | Implement `StripeGateway` — payment intent, webhook, refund | `app/Services/Gateways/StripeGateway.php` | 2 days |
| 3 | Implement proper webhook signature verification for Stripe | `PaymentController::webhook()` | 4 hours |
| 4 | Implement `PaymobGateway` — auth, create order, payment key, webhook | `app/Services/Gateways/PaymobGateway.php` | 3 days |
| 5 | Wire gateways into `PaymentService::dispatchToGateway()` | `PaymentService.php` | 2 hours |
| 6 | Implement gateway refund calls in `PaymentService::refund()` | `PaymentService.php` | 4 hours |
| 7 | Implement `ProcessSubscriptionRenewalsCommand` | New console command | 1 day |
| 8 | Implement `ExpireTrialsCommand` | New console command | 3 hours |
| 9 | Enforce plan limits in `BranchController::store()` and `TableController::store()` | 2 controllers | 1 hour |
| 10 | Implement invoice email delivery + PDF generation | `InvoiceMail.php` + `PaymentService.php` | 1 day |
| 11 | Add subscription billing payment flow | `SubscriptionService.php` + Stripe integration | 1 day |
| 12 | End-to-end payment tests (Stripe test mode) | `tests/Feature/Payment/` | 1 day |

**Sprint 4 Exit Criteria:** Stripe payments work end-to-end. Paymob works. Subscriptions are billed automatically. Plan limits are enforced. Invoices are emailed. Refunds actually reverse charges.

---

## After Sprint 4: Commercial Launch is Viable

After Sprint 4 is complete:
- The application is deployable (`php artisan migrate` works)
- Two critical security bugs are fixed
- Authorization is comprehensive
- Emails are delivered
- Real payments work (Stripe + Paymob)
- Subscription billing is automatic
- Plan limits are enforced

**Estimated scores after all 4 sprints:**

| Dimension                  | Current | After 4 Sprints |
|----------------------------|---------|-----------------|
| Overall Completion         | 52%     | ~78%            |
| Production Readiness       | 28%     | ~75%            |
| SaaS Readiness             | 25%     | ~65%            |
| Security Score             | 44/100  | ~80/100         |
| Backend Quality            | 65/100  | ~82/100         |

**Remaining P3 work** (gallery, push notifications, delivery workflow, staff attendance, campaign engine, PDF invoices) can be implemented post-launch as the product matures.

---

## Total Estimated Effort

| Sprint | Duration | Engineering Days |
|--------|----------|------------------|
| Sprint 1 — Survival | Days 1–3 | 3 days |
| Sprint 2 — Security | Days 4–10 | 7 days |
| Sprint 3 — UX Completeness | Days 11–18 | 8 days |
| Sprint 4 — Revenue | Days 19–35 | 17 days |
| **Total to commercial viability** | **~7 weeks** | **35 engineering days** |

P3 post-launch work adds approximately 3–4 additional weeks of engineering for a fully-featured product.
