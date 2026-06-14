# Extended Installation Guide
## Restaurant Reservation Platform v2.0

---

## What's New in v2.0

15 new modules on top of the existing v1 backend:
Menu, Orders, QR Ordering, Waiting List, Payments, Promotions, Loyalty,
Staff, Advanced Analytics, Subscriptions, Marketplace, Delivery, Events, Group Bookings, Customer Profiles.

---

## Running New Migrations

```bash
# Run only the new extension migrations
php artisan migrate

# Or run all from scratch
php artisan migrate:fresh --seed
```

The new migrations are:
- `2024_02_01_000001_create_menu_tables.php`
- `2024_02_01_000002_create_order_tables.php`
- `2024_02_01_000003_create_qr_waiting_payment_tables.php`
- `2024_02_01_000004_create_extended_tables.php`

---

## Running Tests

```bash
# All tests
php artisan test

# New module tests only
php artisan test tests/Feature/Menu
php artisan test tests/Feature/Order
php artisan test tests/Feature/Payment
php artisan test tests/Feature/Loyalty
php artisan test tests/Feature/Promotion
php artisan test tests/Feature/WaitingList
php artisan test tests/Feature/Subscription
php artisan test tests/Feature/Event
php artisan test tests/Feature/Analytics
php artisan test tests/Feature/Staff
php artisan test tests/Feature/Delivery
php artisan test tests/Feature/QrCode
php artisan test tests/Feature/Marketplace
```

---

## New Environment Variables

```dotenv
# VAT Rate (default 14% Egypt)
VAT_RATE=0.14

# Payment Gateways (configure as needed)
PAYMOB_API_KEY=
PAYMOB_INTEGRATION_ID=
STRIPE_SECRET_KEY=
STRIPE_PUBLISHABLE_KEY=
FAWRY_MERCHANT_CODE=
FAWRY_SECURITY_KEY=

# Loyalty
LOYALTY_POINTS_PER_EGP=1
LOYALTY_POINTS_TO_EGP_RATE=0.1
```

---

## Payment Gateway Integration

The payment system uses an abstract Strategy pattern. To add a real gateway:

1. Open `app/Services/PaymentService.php`
2. Find `initiatePaymob()`, `initiateStripe()`, or `initiateFawry()`
3. Implement the actual API call using the gateway's SDK

Example for Stripe:
```php
private function initiateStripe(Payment $payment): array
{
    $stripe = new \Stripe\StripeClient(config('services.stripe.secret'));

    $intent = $stripe->paymentIntents->create([
        'amount'   => (int) ($payment->amount * 100),
        'currency' => strtolower($payment->currency),
        'metadata' => ['payment_id' => $payment->id],
    ]);

    return ['client_secret' => $intent->client_secret, 'status' => 'requires_payment_method'];
}
```

---

## Subscription Plan Setup

Plans are seeded automatically. To add custom plans:

```bash
php artisan tinker
>>> \App\Models\Plan::create([
...     'name'          => 'Custom Plan',
...     'slug'          => 'custom',
...     'tier'          => 'enterprise',
...     'price_monthly' => 1499,
...     'price_yearly'  => 14990,
...     'max_branches'  => 50,
...     'max_tables'    => 500,
...     'is_active'     => true,
...     'features'      => ['all_features'],
... ]);
```

---

## QR Code Image Generation

The `QrCode` model stores a `qr_image_path`. To generate actual QR images:

```bash
composer require SimpleSoftwareIO/simple-qrcode
```

Then in `QrCodeService`, after creating the record:
```php
$qrPath = 'qr/' . $qr->uuid . '.svg';
QrCodeGenerator::format('svg')->generate(
    url("/api/v1/qr/scan/{$qr->uuid}"),
    Storage::disk('public')->path($qrPath)
);
$qr->update(['qr_image_path' => $qrPath]);
```

---

## Loyalty Points Configuration

Default rate: 1 point per 1 EGP spent, 100 points = 10 EGP discount.

Multipliers by tier:
- Bronze: ×1.0
- Silver: ×1.5
- Gold: ×2.0
- Platinum: ×3.0

Tier thresholds (lifetime points):
- Silver: 500 pts
- Gold: 2,000 pts
- Platinum: 5,000 pts

---

## Scheduler (new commands)

No new scheduled commands needed — existing scheduler handles expiry and reminders.

For waiting list promotion, call the promote-next endpoint from the frontend
when a table becomes available, or hook it into `ReservationService::cancel()`.

---

## File Structure Added

```
app/
├── Enums/           +10 new enums
├── Models/          +35 new models (total 43)
├── Services/        +14 new services (total 21)
├── Http/
│   └── Controllers/Api/V1/
│       ├── Menu/
│       ├── Order/
│       ├── Payment/
│       ├── WaitingList/
│       ├── Promotion/
│       ├── Loyalty/
│       ├── Staff/
│       ├── Event/
│       ├── Delivery/
│       └── Marketplace/
├── Policies/        +OrderPolicy
database/
├── migrations/      +4 new migration files
├── seeders/         Updated DatabaseSeeder
├── factories/       +OrderFactory
tests/Feature/
├── Menu/
├── Order/
├── Payment/
├── Loyalty/
├── Promotion/
├── WaitingList/
├── Subscription/
├── Event/
├── Analytics/
├── Staff/
├── Delivery/
├── QrCode/
└── Marketplace/
```
