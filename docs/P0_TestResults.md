# P0 Test Results

**Run Date:** 2026-06-11  
**Command:** `php artisan test tests/Feature/P0 --no-ansi`  
**Environment:** SQLite :memory:, Laravel 12, PHP (Windows)

---

## P0 Suite Result: ✅ 42/42 PASSED

```
 PASS  Tests\Feature\P0\GroupBookingAuthTest
  ✓ guest cannot create group booking                     2.17s
  ✓ guest cannot view own group bookings                  0.41s
  ✓ guest cannot view single group booking                0.40s
  ✓ guest cannot confirm group booking                    0.40s
  ✓ guest cannot cancel group booking                     0.41s
  ✓ guest cannot list restaurant group bookings           0.39s
  ✓ authenticated customer can create group booking       0.47s
  ✓ authenticated customer can view own booking           0.46s
  ✓ authenticated customer can cancel own booking         0.45s
  ✓ authenticated customer can list own bookings          0.44s
  ✓ customer cannot view another customers booking        0.45s
  ✓ customer cannot cancel another customers booking      0.48s
  ✓ customer cannot confirm any booking                   0.45s
  ✓ customer cannot list restaurant group bookings        0.44s
  ✓ restaurant owner can confirm booking                  0.47s
  ✓ restaurant owner can list all restaurant bookings     0.47s

 PASS  Tests\Feature\P0\MarketplaceServiceTest
  ✓ marketplace service is resolvable                     0.21s
  ✓ delivery service is resolvable                        0.09s
  ✓ marketplace service is not instance of delivery       0.10s
  ✓ delivery service is not instance of marketplace       0.09s
  ✓ marketplace service file contains exactly one class   0.09s
  ✓ delivery service file contains exactly one class      0.09s
  ✓ marketplace featured returns paginator                0.10s
  ✓ marketplace sponsored returns paginator               0.10s

 PASS  Tests\Feature\P0\MigrationIntegrityTest
  ✓ users table exists after migration                    0.13s
  ✓ users table has all project columns                   0.13s
  ✓ no duplicate table exists                             0.12s
  ✓ supporting tables exist                               0.10s
  ✓ user can be created with phone                        0.10s
  ✓ user supports soft delete                             0.12s

 PASS  Tests\Feature\P0\WebhookSecurityTest
  ✓ webhook with no gateway header is rejected            0.45s
  ✓ webhook with unknown gateway is rejected              0.41s
  ✓ cash gateway webhook is rejected                      0.39s
  ✓ stripe webhook without signature header is rejected   0.38s
  ✓ stripe webhook with invalid signature is rejected     0.40s
  ✓ stripe webhook with stale timestamp is rejected       0.39s
  ✓ stripe webhook with tampered payload is rejected      0.40s
  ✓ already paid webhook acknowledged without reprocess   0.38s
  ✓ unknown payment number returns acknowledged           0.39s
  ✓ valid stripe webhook confirms payment                 0.41s
  ✓ valid stripe webhook creates payment log              0.41s
  ✓ attacker cannot confirm without valid signature       0.40s

Tests:    42 passed (67 assertions)
Duration: 18.51s
```

---

## Full Suite Result: 140 passed / 16 pre-existing failures

**Command:** `php artisan test --no-ansi`

```
Tests:    16 failed, 140 passed (305 assertions)
Duration: 83.85s
```

### Pre-Existing Failures (NOT introduced by P0 work)

All 16 failures existed before the P0 remediation. They are P1/P2 issues documented in `docs/RoadToProduction.md`.

| Test | Root Cause | Priority |
|------|-----------|----------|
| `AuthTest > user can register` | `Route [verification.verify] not defined` — email verification routes not configured | P1 |
| `AnalyticsTest > owner can access full dashboard` | Analytics endpoint 500 error — incomplete service implementation | P1 |
| `AnalyticsTest > peak hours returns correct structure` | Same as above | P1 |
| `AvailabilityTest > table not returned when already booked` | Double-booking detection logic incomplete | P1 |
| `AvailabilityTest > overlapping slots detected` | Same as above | P1 |
| `ExampleTest > application returns successful response` | Route `/` returns 404 — no landing page | P2 |
| `MarketplaceTest > nearby returns results with valid coords` | Nearby search 500 error — geolocation service incomplete | P1 |
| `MenuTest > owner can create menu item with variants` | Menu variants 500 error | P1 |
| `ReservationTest > reservation fails when table is already booked` | Double-booking guard returns 201 instead of 409 | P1 |
| `ReservationTest > customer can view own reservations` | Assertion mismatch in reservation list | P1 |
| `TableTest > owner can create table` | Table creation 500 error | P1 |
| `TableTest > owner can update table position` | Table update 500 error | P1 |
| `TableTest > owner can bulk update layout` | Returns 404 instead of 200 | P1 |
| `WaitingListTest > positions incremented correctly` | WaitingList queue logic incomplete | P1 |
| `WaitingListTest > customer cannot join twice` | Duplicate prevention returns 500 instead of 422 | P1 |
| `WaitingListTest > queue status is returned` | Missing `estimated_wait_minutes` key in response | P1 |

**Conclusion:** Zero regressions introduced by P0 work. All pre-existing test results are unchanged.

---

## P0 Coverage by Issue

| P0 Issue | Test File | Tests | Coverage |
|---------|-----------|-------|---------|
| P0-001: Duplicate migration | MigrationIntegrityTest | 6 | Schema structure, phone column, soft delete |
| P0-002: Group booking auth | GroupBookingAuthTest | 16 | 401 for guests, 403 for wrong users, 200/201 for allowed |
| P0-003: PSR-4 compliance | MarketplaceServiceTest | 8 | Container resolution, class count, return types |
| P0-004: Webhook security | WebhookSecurityTest | 12 | HMAC, replay, idempotency, info leakage, fraud |
| **Total** | | **42** | |
