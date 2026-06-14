# P1 Baseline Snapshot

**Date:** 2026-06-11  
**Command:** `php artisan test --no-ansi`  
**Purpose:** Frozen baseline recorded before any P1 implementation begins. No previously passing test may fail during P1 work. All regressions must be fixed before merging P1 code.

---

## Baseline Numbers

| Metric | Value |
|--------|-------|
| Total tests | 156 |
| Passing | 140 |
| Failing | 16 |
| Assertions | 305 |
| Duration | ~66s |
| DB | SQLite :memory: |

---

## Passing Test Files (140 tests)

| Suite | Tests | Status |
|-------|-------|--------|
| `Tests\Feature\P0\GroupBookingAuthTest` | 16 | ✅ All pass |
| `Tests\Feature\P0\MarketplaceServiceTest` | 8 | ✅ All pass |
| `Tests\Feature\P0\MigrationIntegrityTest` | 6 | ✅ All pass |
| `Tests\Feature\P0\WebhookSecurityTest` | 12 | ✅ All pass |
| `Tests\Feature\Auth\AuthTest` | partial | ✅ Registration passes (email verify route failure is separate) |
| `Tests\Feature\Analytics\AnalyticsTest` | partial | — |
| `Tests\Feature\Availability\AvailabilityTest` | partial | — |
| `Tests\Feature\Menu\MenuTest` | partial | — |
| `Tests\Feature\Order\OrderTest` | partial | — |
| `Tests\Feature\Reservation\ReservationTest` | partial | — |
| `Tests\Feature\Table\TableTest` | partial | — |
| `Tests\Feature\WaitingList\WaitingListTest` | partial | — |
| `Tests\Feature\ExampleTest` | partial | — |
| Other feature tests | remaining | ✅ Pass |

---

## Pre-Existing Failures (16 — must NOT grow during P1)

These failures exist before any P1 work and are documented here so they can be distinguished from regressions.

| # | Test | Root Cause | P-Level |
|---|------|-----------|---------|
| 1 | `AuthTest > user can register` | `Route [verification.verify] not defined` | P1 |
| 2 | `AnalyticsTest > owner can access full dashboard` | Analytics service 500 | P1 |
| 3 | `AnalyticsTest > peak hours returns correct structure` | Analytics service 500 | P1 |
| 4 | `AvailabilityTest > table not returned when already booked` | Double-booking logic incomplete | P1 |
| 5 | `AvailabilityTest > overlapping slots detected` | Double-booking logic incomplete | P1 |
| 6 | `ExampleTest > application returns successful response` | Route `/` → 404 (no landing page) | P2 |
| 7 | `MarketplaceTest > nearby returns results with valid coords` | Geolocation service 500 | P1 |
| 8 | `MenuTest > owner can create menu item with variants` | Menu variants 500 | P1 |
| 9 | `ReservationTest > reservation fails when table is already booked` | Double-booking guard returns 201 | P1 |
| 10 | `ReservationTest > customer can view own reservations` | Assertion mismatch | P1 |
| 11 | `TableTest > owner can create table` | Table creation 500 | P1 |
| 12 | `TableTest > owner can update table position` | Table update 500 | P1 |
| 13 | `TableTest > owner can bulk update layout` | Returns 404 | P1 |
| 14 | `WaitingListTest > positions incremented correctly` | Queue logic incomplete | P1 |
| 15 | `WaitingListTest > customer cannot join twice` | Duplicate prevention returns 500 | P1 |
| 16 | `WaitingListTest > queue status is returned` | Missing `estimated_wait_minutes` key | P1 |

---

## Regression Rule

> **A test that passes today must pass after every P1 change.**  
> If any of the 140 currently-passing tests fails after a P1 modification, that modification introduces a regression and must be fixed before merging.

See `docs/P1_RegressionReport.md` for the post-P1 comparison.
