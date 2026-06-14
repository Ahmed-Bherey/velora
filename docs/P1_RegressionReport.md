# P1 Regression Report

**Baseline date:** 2026-06-11  
**Baseline:** 140 passing / 16 pre-existing failures  
**Purpose:** Track regression status as P1 work is completed. Update this document after each major P1 implementation.

---

## Pre-P1 Security Fixes (2026-06-11)

Before beginning P1 feature work, 9 critical IDOR and missing-authorization vulnerabilities were fixed as part of the Pre-P1 Validation Audit. The test suite was re-run after all fixes to confirm no regressions.

### Changes Made

| File | Fix |
|------|-----|
| `app/Policies/GroupReservationPolicy.php` | Fixed `userManagesRestaurant()` — managers now correctly checked via `branches()->whereHas('managers')` |
| `app/Policies/OrderPolicy.php` | Added staff cancellation path to `cancel()` |
| `app/Http/Controllers/Api/V1/Order/OrderController.php` | Added `$this->authorize('cancel', $order)` to `cancel()` |
| `app/Http/Controllers/Api/V1/Menu/MenuController.php` | Added `restaurant_id` ownership checks to `updateCategory()`, `destroyCategory()`, `updateItem()`, `destroyItem()` |
| `app/Http/Controllers/Api/V1/Promotion/PromotionController.php` | Added `restaurant_id` ownership checks to `updateCoupon()`, `destroyCoupon()` |
| `app/Http/Controllers/Api/V1/Delivery/DeliveryController.php` | Added `branch_id` ownership check to `updateZone()` |
| `app/Http/Controllers/Api/V1/Staff/StaffController.php` | Added `authorize('update', $staff->restaurant)` to `createShift()`; added branch-scoped auth to `shifts()` |
| `app/Http/Controllers/Api/V1/WaitingList/WaitingListController.php` | Added restaurant authorization to `promoteNext()` |

### Post-Fix Test Result

```
Tests:    16 failed, 140 passed (305 assertions)
Duration: ~66s
```

**Result: ZERO REGRESSIONS.** Exactly the same 140 pass / 16 fail as the baseline.

---

## P1 Work Tracking

> Update this section after each P1 feature is implemented.

| P1 Task | Implemented | Tests Before | Tests After | Regressions |
|---------|-------------|-------------|-------------|-------------|
| *(none yet)* | — | 140 pass | — | — |

---

## How to Update This Report

After completing a P1 task:

1. Run `php artisan test --no-ansi`
2. Note the total passing count and any new failures
3. If any previously-passing test now fails, fix the regression before logging here
4. Add a row to the P1 Work Tracking table above with the results
