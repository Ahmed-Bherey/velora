# P0 Security Verification

**Date:** 2026-06-11  
**Reviewer:** Principal Laravel Architect + Senior Security Engineer

---

## Security Question Checklist

### 1. Is the duplicate migration issue fixed?

**✅ YES — Fully resolved.**

`database/migrations/0001_01_01_000000_create_users_table.php` is now the single authoritative migration for the `users` table. It includes all project-specific columns (`phone`, `deleted_at`).

`database/migrations/2024_01_01_000001_create_users_table.php` has been neutralised to a tracked no-op. The `up()` and `down()` methods are intentionally empty, with comments explaining why. This prevents breaking deployments that already ran this file while also preventing the duplicate-table error on fresh installs.

**Verification:**
```
php artisan migrate:fresh
# All 14 migrations run successfully with no errors

Tests\Feature\P0\MigrationIntegrityTest — 6/6 PASSED
  ✓ users table exists after migration
  ✓ users table has all project columns
  ✓ no duplicate table exists
  ✓ supporting tables exist
  ✓ user can be created with phone
  ✓ user supports soft delete
```

---

### 2. Are Group Booking routes protected?

**✅ YES — All routes now require authentication; all sensitive operations require authorization.**

**Authentication (auth:sanctum):** All five group-booking routes are now inside the `auth:sanctum` middleware group in `routes/api.php`. Unauthenticated requests receive `401 Unauthorized`.

**Authorization (GroupReservationPolicy):**

| Action | Who is allowed |
|--------|---------------|
| `store` — create booking | Any authenticated user |
| `myGroupBookings` — list own bookings | Any authenticated user (returns only their own) |
| `show` — view a booking | Booking owner OR restaurant staff/owner |
| `confirm` — confirm a booking | Restaurant staff/owner only |
| `cancel` — cancel a booking | Booking owner OR restaurant staff/owner |
| `index` — list all restaurant bookings | Restaurant staff/owner only |

**Verification:**
```
Tests\Feature\P0\GroupBookingAuthTest — 16/16 PASSED
  ✓ guest cannot create group booking           → 401
  ✓ guest cannot view own group bookings        → 401
  ✓ guest cannot view single group booking      → 401
  ✓ guest cannot confirm group booking          → 401
  ✓ guest cannot cancel group booking           → 401
  ✓ guest cannot list restaurant bookings       → 401
  ✓ customer can create group booking           → 201
  ✓ customer can view own booking               → 200
  ✓ customer can cancel own booking             → 200
  ✓ customer can list own bookings              → 200
  ✓ customer cannot view another's booking      → 403
  ✓ customer cannot cancel another's booking    → 403
  ✓ customer cannot confirm any booking         → 403
  ✓ customer cannot list restaurant bookings    → 403
  ✓ restaurant owner can confirm booking        → 200
  ✓ restaurant owner can list all bookings      → 200
```

---

### 3. Is MarketplaceService PSR-4 compliant?

**✅ YES — One class per file; both services resolve independently.**

`app/Services/MarketplaceService.php` previously contained two class definitions (`MarketplaceService` and `DeliveryService`). This violated PSR-4 and caused autoloader collisions. The file now contains only `MarketplaceService`.

`app/Services/DeliveryService.php` is unchanged and contains only `DeliveryService`.

**Verification:**
```
Tests\Feature\P0\MarketplaceServiceTest — 8/8 PASSED
  ✓ marketplace service is resolvable
  ✓ delivery service is resolvable
  ✓ marketplace service is not instanceof delivery service
  ✓ delivery service is not instanceof marketplace service
  ✓ MarketplaceService.php contains exactly one class definition
  ✓ DeliveryService.php contains exactly one class definition
  ✓ featured() returns LengthAwarePaginator
  ✓ sponsored() returns LengthAwarePaginator
```

---

### 4. Is payment webhook spoofing prevented?

**✅ YES — Cryptographic signature verification is enforced for all supported gateways before any database work is performed.**

**Threat model addressed:**

An attacker who knows a valid `payment_number` (returned by `POST /api/v1/payments/initiate`) **cannot** mark a payment as PAID by calling the webhook endpoint without a valid HMAC/signature from the actual payment gateway. This is the primary fraud vector the remediation was designed to close.

**Hardened webhook flow:**
```
POST /api/v1/payments/webhook
  │
  ├─ Step 1: Parse X-Gateway header
  │   └─ Unknown/missing → 400 (logged)
  │
  ├─ Step 2: WebhookVerificationService::verify()
  │   ├─ Stripe  : HMAC-SHA256("t.rawBody"), Stripe-Signature header, 300s replay window
  │   ├─ Paymob  : HMAC-SHA512(20 concatenated fields), ?hmac= query param
  │   ├─ Fawry   : SHA-256(field concat + security key), messageSignature body field
  │   └─ Cash    : Always → 400 (cash payments are offline only)
  │   Any failure → abort(400) — never 401/403 to prevent info leakage
  │
  ├─ Step 3: Locate payment by payment_number
  │   └─ Not found → 200 "Acknowledged" (no info leak to attacker)
  │
  ├─ Step 4: Idempotency check
  │   └─ Already PAID → 200 "Already processed" (safe for gateway retries)
  │
  └─ Step 5: Confirm payment
      └─ → 200 "Payment confirmed"
```

**Security properties proven by tests:**

| Property | Test | Result |
|----------|------|--------|
| No gateway header rejected | `test_webhook_with_no_gateway_header_is_rejected` | ✅ 400 |
| Unknown gateway rejected | `test_webhook_with_unknown_gateway_is_rejected` | ✅ 400 |
| Cash webhook rejected | `test_cash_gateway_webhook_is_rejected` | ✅ 400 |
| Missing signature rejected | `test_stripe_webhook_without_signature_header_is_rejected` | ✅ 400 |
| Invalid signature rejected | `test_stripe_webhook_with_invalid_signature_is_rejected` | ✅ 400 |
| Replay attack blocked (10 min old) | `test_stripe_webhook_with_stale_timestamp_is_rejected` | ✅ 400 |
| Tampered payload rejected | `test_stripe_webhook_with_tampered_payload_is_rejected` | ✅ 400 |
| Already-PAID idempotent | `test_already_paid_webhook_is_acknowledged_without_reprocessing` | ✅ 200, DB unchanged |
| Unknown payment_number (no info leak) | `test_unknown_payment_number_returns_acknowledged_without_error` | ✅ 200 "Acknowledged" |
| Valid signature confirms payment | `test_valid_stripe_webhook_confirms_payment` | ✅ 200, DB → PAID |
| Valid signature creates audit log | `test_valid_stripe_webhook_creates_payment_log` | ✅ payment_logs row created |
| **Attacker cannot confirm without secret** | `test_attacker_cannot_confirm_payment_without_valid_signature` | ✅ 400, DB stays PENDING |

**The core fraud test passed:** An attacker with a valid `payment_number` but without the Stripe webhook signing secret cannot mark a payment as PAID.

---

### 5. Can the application safely proceed to P1 work?

**✅ YES — All critical blockers are resolved.**

**What was blocking:**

| Blocker | Impact | Status |
|---------|--------|--------|
| Migration crash on fresh deploy | Application cannot be deployed at all | ✅ Fixed |
| Unauthenticated group booking routes | Any anonymous user could create/cancel/confirm events | ✅ Fixed |
| PSR-4 violation in MarketplaceService | Autoloader crash when both services are loaded | ✅ Fixed |
| Webhook fraud vulnerability | Attacker could mark payments as PAID without paying | ✅ Fixed |

**Current readiness scores (updated):**

| Dimension | Before P0 | After P0 |
|-----------|-----------|----------|
| Migration chain | ❌ Crashes | ✅ Runs clean |
| Authentication | ⚠️ Some routes exposed | ✅ All protected |
| Webhook security | ❌ No verification | ✅ HMAC enforced |
| Test suite (P0) | N/A (0 tests) | ✅ 42/42 passing |
| PSR-4 compliance | ❌ Class collision | ✅ One class per file |

**P1 work can now begin.** The application can be deployed to a staging environment. The 16 pre-existing test failures are all P1/P2 issues documented in `docs/RoadToProduction.md` and do not block a staging deployment.

---

## Required Environment Variables (for production deployment)

The webhook security implementation requires these `.env` variables to be set before any gateway goes live:

```dotenv
# Stripe
STRIPE_WEBHOOK_SECRET=whsec_...
STRIPE_WEBHOOK_TOLERANCE=300          # Optional; default 300 seconds

# Paymob
PAYMOB_HMAC_SECRET=...

# Fawry
FAWRY_SECURITY_KEY=...
```

If a secret is not configured, the corresponding gateway's webhook will be rejected with 400 (fail-safe behaviour — no unverified payments are ever processed).
