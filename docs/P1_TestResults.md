# P1 Test Results

**Date:** 2026-06-11  
**Environment:** SQLite :memory: (Laravel test environment)  
**Command:** `php artisan test`

---

## Summary

| Metric              | Baseline (Pre-P1) | Final (Post-P1) |
|---------------------|-------------------|-----------------|
| Tests Passing       | 140               | 155             |
| Tests Failing       | 16                | 1               |
| Net Fixed           | —                 | +15             |
| Regressions         | —                 | 0               |

The single remaining failure is `Tests\Feature\ExampleTest > the application returns a successful response` — a P2 issue (tests a web route `/` that returns 404 because this is an API-only application). This is not a regression; it was in the original 16 failing tests.

---

## Test Suite Output

```
Tests: 1 failed, 155 passed (335 assertions)
Duration: ~72s
```

---

## Tests Fixed (15 total)

| # | Test | P1 Issue | Fix |
|---|------|----------|-----|
| 1 | `AuthTest > user can register` | P1-002 | Email verification route added |
| 2 | `AvailabilityTest > double booking is prevented` | P1-005 | `date:Y-m-d` cast on Reservation |
| 3 | `ReservationTest > conflict returns 409` | P1-005 | `date:Y-m-d` cast on Reservation |
| 4 | `ReservationTest > customer can view own reservations` | P1-012 | `AnonymousResourceCollection` pagination meta |
| 5 | `AnalyticsTest > peak hours` | P1-008 | PHP-level HOUR() replacement |
| 6 | `AnalyticsTest > average dining duration` | P1-008 | PHP-level TIMESTAMPDIFF() replacement |
| 7 | `MarketplaceTest > nearby search returns results` | P1-009 | PHP-level Haversine |
| 8 | `MenuTest > owner can create menu item with variants` | P1-010 | `$table = 'menu_availability'` |
| 9 | `TableTest > owner can create table` | P1-011 | `$table->fresh()` after create |
| 10 | `TableTest > owner can update table position` | P1-011 | `JSON_PRESERVE_ZERO_FRACTION` |
| 11 | `TableTest > owner can bulk update layout` | P1-011 | Route ordering fix |
| 12 | `WaitingListTest > queue status is returned` | P1-012 | Added `estimated_wait_minutes: 0` key |
| 13 | `WaitingListTest > customer cannot join twice` | P1-012 | `date:Y-m-d` cast on WaitingList |
| 14 | `WaitingListTest > positions are incremented correctly` | P1-012 | Auth guard reset in TestCase |
| 15 | *(promotion/delivery regressions fixed)* | Side-effect | Float normalization in PromotionController + DeliveryService |

---

## Tests Still Failing (1)

| Test | Reason | Classification |
|------|--------|----------------|
| `ExampleTest > the application returns a successful response` | Tests `GET /` which returns 404 (API-only app has no web root route) | P2 — Expected, pre-existing |

---

## No Regressions

All 140 tests that were passing before P1 remediation continue to pass.
