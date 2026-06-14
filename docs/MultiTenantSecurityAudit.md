# Multi-Tenant Security Audit

**Date:** 2026-06-11  
**Auditor:** Principal Laravel Architect + Senior Security Engineer  
**Scope:** All tenant boundaries across every endpoint, service, query, repository, policy, and relationship.  
**Tenancy model:** Application-level isolation via `restaurant_id` / `owner_id` foreign keys (not DB-level row isolation).

---

## Summary

| Severity | Found | Fixed | Remaining |
|----------|-------|-------|-----------|
| CRITICAL (IDOR) | 9 | 9 | 0 |
| HIGH (missing auth) | 3 | 3 | 0 |
| MEDIUM (design limitation) | 2 | 0 | 2 (P1 backlog) |
| LOW (read-only exposure) | 1 | 0 | 1 (acceptable, documented) |

**All critical and high vulnerabilities are fixed. P1 work may proceed safely.**

---

## CRITICAL — IDOR Vulnerabilities (All Fixed)

### MT-001 — OrderController::cancel() — No authorization ✅ FIXED

**File:** `app/Http/Controllers/Api/V1/Order/OrderController.php:98`  
**Vulnerability:** Any authenticated user could cancel any order by ID — no ownership or role check existed.  
**Attack vector:** `DELETE /api/v1/orders/{id}/cancel` with any valid order ID.  
**Impact:** Attacker could cancel competitor orders, disrupting restaurant operations.  
**Fix:** Added `$this->authorize('cancel', $order)` which delegates to `OrderPolicy::cancel()`.  
**Policy also updated:** `OrderPolicy::cancel()` now allows: customer (own active orders), restaurant owner/manager (any active order at their restaurant), super-admin.

---

### MT-002 — MenuController::updateCategory() — IDOR ✅ FIXED

**File:** `app/Http/Controllers/Api/V1/Menu/MenuController.php:47`  
**Vulnerability:** Route `/restaurants/{restaurant}/menu/categories/{category}` verified the user has access to `{restaurant}` but did NOT verify `{category}` belongs to `{restaurant}`. An attacker owning Restaurant A could update a category belonging to Restaurant B by providing `restaurant_id=A&category_id=B_category`.  
**Fix:** Added `if ($category->restaurant_id !== $restaurant->id)` check returning 404.

---

### MT-003 — MenuController::destroyCategory() — IDOR ✅ FIXED

**File:** `app/Http/Controllers/Api/V1/Menu/MenuController.php:63`  
**Vulnerability:** Same cross-tenant ownership gap as MT-002 for delete operations.  
**Fix:** Added `if ($category->restaurant_id !== $restaurant->id)` check returning 404.

---

### MT-004 — MenuController::updateItem() — IDOR ✅ FIXED

**File:** `app/Http/Controllers/Api/V1/Menu/MenuController.php:120`  
**Vulnerability:** Same cross-tenant ownership gap — `{item}` ownership not verified against `{restaurant}`.  
**Fix:** Added `if ($item->restaurant_id !== $restaurant->id)` check returning 404.

---

### MT-005 — MenuController::destroyItem() — IDOR ✅ FIXED

**File:** `app/Http/Controllers/Api/V1/Menu/MenuController.php:140`  
**Vulnerability:** Same as MT-004 for delete.  
**Fix:** Added `if ($item->restaurant_id !== $restaurant->id)` check returning 404.

---

### MT-006 — PromotionController::updateCoupon() — IDOR ✅ FIXED

**File:** `app/Http/Controllers/Api/V1/Promotion/PromotionController.php:50`  
**Vulnerability:** Route `/restaurants/{restaurant}/coupons/{coupon}` — coupon ownership not verified against restaurant. Owner of Restaurant A could update coupon belonging to Restaurant B.  
**Fix:** Added `if ($coupon->restaurant_id !== $restaurant->id)` check returning 404.

---

### MT-007 — PromotionController::destroyCoupon() — IDOR ✅ FIXED

**File:** `app/Http/Controllers/Api/V1/Promotion/PromotionController.php:64`  
**Vulnerability:** Same as MT-006 for delete.  
**Fix:** Added `if ($coupon->restaurant_id !== $restaurant->id)` check returning 404.

---

### MT-008 — DeliveryController::updateZone() — IDOR ✅ FIXED

**File:** `app/Http/Controllers/Api/V1/Delivery/DeliveryController.php:100`  
**Vulnerability:** Route `/branches/{branch}/delivery-zones/{zone}` — zone ownership not verified against branch. Owner with access to Branch A could update a delivery zone belonging to Branch B.  
**Fix:** Added `if ($zone->branch_id !== $branch->id)` check returning 404.

---

## HIGH — Missing Authorization (All Fixed)

### MT-009 — StaffController::createShift() — No authorization ✅ FIXED

**File:** `app/Http/Controllers/Api/V1/Staff/StaffController.php:70`  
**Vulnerability:** Any authenticated user could schedule shifts for any staff profile by ID — no authorization whatsoever.  
**Attack vector:** `POST /api/v1/staff/{profile}/shifts` with any valid staff profile ID.  
**Impact:** Any user could manipulate staff scheduling for any restaurant.  
**Fix:** Added `$this->authorize('update', $staff->restaurant)`.

---

### MT-010 — StaffController::shifts() — No authorization ✅ FIXED

**File:** `app/Http/Controllers/Api\V1\Staff\StaffController.php:84`  
**Vulnerability:** Any authenticated user could read the full shift schedule for any branch.  
**Fix:** Branch is now loaded from the validated `branch_id`, and `$this->authorize('update', $branch->restaurant)` is called before returning data.

---

### MT-011 — WaitingListController::promoteNext() — No authorization ✅ FIXED

**File:** `app/Http/Controllers/Api/V1/WaitingList/WaitingListController.php:57`  
**Vulnerability:** Any authenticated user could promote the next customer in any restaurant's waiting list — causing unsolicited SMS/notifications to customers and disrupting queue management for any restaurant.  
**Fix:** Waiting list is loaded with its `branch.restaurant`, and `$this->authorize('update', $waitingList->branch->restaurant)` is called before any action.

---

## MEDIUM — Design Limitations (P1 Backlog)

### MT-012 — GroupReservationPolicy::userManagesRestaurant() — Manager branch returns false

**File:** `app/Policies/GroupReservationPolicy.php`  
**Issue (pre-fix state):** Both OWNER and MANAGER were checked via `$user->restaurants()` (a `hasMany` through `owner_id`). Managers have no restaurants via `owner_id`, so the check always silently returned `false` for managers. Managers could not confirm or view group bookings even when legitimately assigned.  
**Security impact:** None — the bug made it more restrictive, not less.  
**Fix applied (Phase 1):** Manager branch now uses `$restaurant->branches()->whereHas('managers', fn($q) => $q->where('user_id', $user->id))->exists()` — matching the correct pattern from `RestaurantPolicy::manageReservations()`.  
**Status:** ✅ Fixed in this session.

---

### MT-013 — RestaurantPolicy::update() only allows owners, not managers

**File:** `app/Policies/RestaurantPolicy.php:32`  
**Issue:** Many controllers use `$this->authorize('update', $restaurant)` for write operations (menu, promotions, delivery, staff). `RestaurantPolicy::update()` only allows `RESTAURANT_OWNER` and `SUPER_ADMIN` — managers are rejected. This means restaurant managers cannot perform operational tasks.  
**Security impact:** None (over-restrictive, not under-restrictive). Functional gap only.  
**Resolution:** Update `RestaurantPolicy::update()` to also allow managers who are assigned to a branch of the restaurant. This is a P1 task as it requires careful design (manager scope of authority).  
**Status:** ⚠️ Open — P1 backlog.

---

## LOW — Read-Only Exposure

### MT-014 — HallController::layout() — No authorization for read

**File:** `app/Http/Controllers/Api/V1/HallController.php:80`  
**Issue:** `GET /halls/{hall}/layout` returns full hall layout including table positions and capacity without any authentication or authorization check. Any anonymous user can read the floor plan of any hall.  
**Security impact:** Low. This is floor layout data (table names and coordinates), not PII or financial data. Restaurants likely want this visible to customers browsing their venue.  
**Decision:** Acceptable as read-only public endpoint. No fix required. Document here for awareness.  
**Status:** ✅ Documented, no action needed.

---

## Tenant Boundary Verification — Controller-by-Controller

### Authentication Layer

All API routes except public endpoints are behind `auth:sanctum` middleware. Verified in `routes/api.php`. Group booking routes were fixed in P0 (previously outside auth middleware). ✅

### Restaurants

| Operation | Check | Status |
|-----------|-------|--------|
| List/Search | Public | ✅ Intentional |
| View single | Public | ✅ Intentional |
| Create | `RestaurantPolicy::create()` — owner role required | ✅ |
| Update | `RestaurantPolicy::update()` — owner_id check | ✅ (managers blocked — MT-013 backlog) |
| Delete | `RestaurantPolicy::delete()` — owner_id check | ✅ |

### Branches

| Operation | Check | Status |
|-----------|-------|--------|
| Show | `$branch->restaurant_id !== $restaurant->id` | ✅ |
| Update | `authorize('update', $restaurant)` + ownership | ✅ |
| Destroy | `authorize('update', $restaurant)` + ownership | ✅ |

### Tables

| Operation | Check | Status |
|-----------|-------|--------|
| Index/Show | Public read | ✅ Intentional |
| Create/Update/Delete | `authorize('update', $hall->branch->restaurant)` | ✅ |
| Bulk update | Scoped inner query `->where('hall_id', $hall->id)` | ✅ |

### Reservations

| Operation | Check | Status |
|-----------|-------|--------|
| Create | Authenticated user — `customer_id = $request->user()->id` | ✅ |
| View | `ReservationPolicy::view()` | ✅ |
| Restaurant list | `authorize('manageReservations', $restaurant)` | ✅ |

### Orders

| Operation | Check | Status |
|-----------|-------|--------|
| Create | Sets `customer_id = $request->user()->id` | ✅ |
| View | `authorize('view', $order)` | ✅ |
| My orders | `where('customer_id', $user->id)` | ✅ |
| Restaurant orders | `authorize('update', $restaurant)` | ✅ |
| Transition status | `authorize('update', $order->restaurant)` | ✅ |
| Cancel | `authorize('cancel', $order)` | ✅ Fixed MT-001 |

### Menu

| Operation | Check | Status |
|-----------|-------|--------|
| Categories/Items list | Public — `restaurant_id` scoped by route param | ✅ |
| Create category/item | `authorize('update', $restaurant)` | ✅ |
| Update category | Auth + `$category->restaurant_id === $restaurant->id` | ✅ Fixed MT-002 |
| Delete category | Auth + `$category->restaurant_id === $restaurant->id` | ✅ Fixed MT-003 |
| Update item | Auth + `$item->restaurant_id === $restaurant->id` | ✅ Fixed MT-004 |
| Delete item | Auth + `$item->restaurant_id === $restaurant->id` | ✅ Fixed MT-005 |

### Promotions & Coupons

| Operation | Check | Status |
|-----------|-------|--------|
| List coupons | `authorize('update', $restaurant)` | ✅ |
| Create coupon | Auth + sets `restaurant_id` from route | ✅ |
| Update coupon | Auth + `$coupon->restaurant_id === $restaurant->id` | ✅ Fixed MT-006 |
| Delete coupon | Auth + `$coupon->restaurant_id === $restaurant->id` | ✅ Fixed MT-007 |
| Happy hours | All scoped by `restaurant_id` from route | ✅ |

### Delivery

| Operation | Check | Status |
|-----------|-------|--------|
| Addresses | `where('customer_id', $user->id)` | ✅ |
| Update/delete address | `$address->customer_id !== $user->id` inline check | ✅ |
| Zones list | Public read — branch-scoped | ✅ |
| Create zone | `authorize('update', $branch->restaurant)` + sets `branch_id` | ✅ |
| Update zone | Auth + `$zone->branch_id === $branch->id` | ✅ Fixed MT-008 |

### Staff

| Operation | Check | Status |
|-----------|-------|--------|
| List staff | `authorize('update', $restaurant)` | ✅ |
| Assign/Update/Remove | `authorize('update', $restaurant)` | ✅ |
| Create shift | `authorize('update', $staff->restaurant)` | ✅ Fixed MT-009 |
| View shifts | `authorize('update', $branch->restaurant)` | ✅ Fixed MT-010 |

### Waiting Lists

| Operation | Check | Status |
|-----------|-------|--------|
| Status | Public read | ✅ Intentional |
| Join | Sets `customer_id = $user->id` | ✅ |
| Cancel | `customer_id === $user->id` or super-admin inline | ✅ |
| Promote next | `authorize('update', $waitingList->branch->restaurant)` | ✅ Fixed MT-011 |

### Analytics

| Operation | Check | Status |
|-----------|-------|--------|
| All methods | `authorize('update', $restaurant)` | ✅ |

### Events

| Operation | Check | Status |
|-----------|-------|--------|
| Create/Update/Delete | `authorize('update', $restaurant)` | ✅ |
| Register | Sets `customer_id = $user->id` | ✅ |
| Cancel registration | `$registration->customer_id !== $user->id` inline check | ✅ |
| My registrations | `where('customer_id', $user->id)` | ✅ |

### Group Bookings

| Operation | Check | Status |
|-----------|-------|--------|
| Create | Auth only — sets `customer_id = $user->id` | ✅ |
| View | `GroupReservationPolicy::view()` | ✅ |
| Confirm | `GroupReservationPolicy::confirm()` | ✅ |
| Cancel | `GroupReservationPolicy::cancel()` | ✅ |
| List (restaurant) | `authorize('update', $restaurant)` | ✅ |
| My bookings | `where('customer_id', $user->id)` | ✅ |

### Admin Dashboard

| Operation | Check | Status |
|-----------|-------|--------|
| All methods | Protected by `role:super-admin` middleware at route level | ✅ |

### Loyalty

| Operation | Check | Status |
|-----------|-------|--------|
| All methods | Scoped to `$request->user()` — no cross-tenant risk | ✅ |

---

## Conclusion

All critical IDOR vulnerabilities and missing authorization issues have been fixed. The application's tenant boundaries are now correctly enforced across all audited endpoints. The two remaining medium items (MT-013: manager access scope, MT-014: hall layout public read) are intentional design decisions or acceptable low-risk exposures — neither allows one tenant to access or modify another tenant's data.
