# Database Audit
**Generated:** 2026-06-11  

---

## Summary

The database schema is architecturally sound with 35+ tables covering the full domain. Indexes are thoughtfully placed on the most critical query paths. Foreign keys use appropriate cascade/nullify rules. The schema is the strongest layer of the project.

---

## Schema Design

### Strengths

1. **Reservation Conflict Prevention** — The `reservations` table has a 5-index strategy:
   - `idx_res_avail` on `(table_id, reservation_date, status)` — primary availability check
   - `idx_res_time_range` on `(table_id, reservation_date, start_time, end_time)` — overlap detection
   - `idx_res_customer` on `(customer_id, status, reservation_date)` — customer history
   - `idx_res_branch_date` on `(branch_id, reservation_date, status)` — daily ops view
   - `idx_res_slot` via raw ALTER TABLE for time-range overlap queries
   This is production-grade index design for the reservation path.

2. **Menu Schema** — Hierarchical categories (parent_id), multilingual names (name/name_ar), rich item metadata (dietary flags, prep time, calories, allergens via ingredients), availability scheduling, variants, and addon groups. Well-normalized.

3. **Payment Audit Trail** — `payment_logs` with event + payload. Every payment state change is logged.

4. **Loyalty** — Clean three-table design: account → transactions → rewards catalog. `balance_after` snapshot on each transaction enables point history reconstruction.

5. **Soft Deletes** — Applied consistently to: restaurants, reservations, menu_categories, menu_items, payments, invoices, orders, coupons, events.

6. **Unique Constraints** — Properly guarding: customer/restaurant review uniqueness, customer/restaurant favorite uniqueness, coupon codes, waiting list per branch/date, event registration uniqueness.

---

## Foreign Keys

All foreign keys are defined with explicit cascade rules:

| Pattern | Usage |
|---------|-------|
| `cascadeOnDelete()` | Child data deleted with parent (order_items → orders, reservation_guests → reservations) |
| `nullOnDelete()` | Optional references preserved with null (hall_id on reservations, parent_id on menu_categories) |
| `constrained()` | Standard FK with cascade where appropriate |

No orphaned FK declarations found. Relationships are consistent with Eloquent model definitions.

---

## Critical Bugs

### 1. Duplicate Users Table Migration — CRITICAL
Files:
- `0001_01_01_000000_create_users_table.php` (Laravel default)
- `2024_01_01_000001_create_users_table.php` (project-added)

Both attempt to `Schema::create('users', ...)`. Running `php artisan migrate` on a fresh database **will fail** with "Base table or view already exists: 1050 Table 'users' already exists."

**Resolution required:** Delete or rename one file before the project can be migrated at all.

### 2. Missing `no_show` Status
The `reservations.status` enum only has: `pending, confirmed, checked_in, completed, cancelled, expired`. No `no_show` value. The `ReservationStatus` enum matches. No-show handling is architecturally absent.

---

## Indexes

| Table | Index Strategy | Assessment |
|-------|---------------|------------|
| reservations | 5 targeted indexes | Excellent |
| orders | index on customer_id+status, order_number unique | Good |
| payments | customer_id+status, order_id | Good |
| menu_items | restaurant_id+category_id+status, restaurant_id+is_featured | Good |
| qr_codes | table_id+is_active, uuid | Good |
| loyalty_transactions | loyalty_account_id+type+created_at | Good |
| waiting_list_entries | waiting_list_id+status+position, customer_id+status | Good |
| featured_listings | type+is_active+starts_at+ends_at | Good |
| users | Only email unique index (default) | Acceptable |

**Missing Indexes:**
- `orders.restaurant_id` — no index, every `getRestaurantOrders()` call does a full scan on large datasets
- `reservations.customer_id` — covered by compound idx_res_customer but not standalone
- `menu_items.is_featured` — covered by compound index but standalone queries may not use it
- `staff_profiles.user_id` — unique constraint exists but could benefit from composite index with restaurant_id

---

## N+1 Query Risks

| Location | Risk |
|----------|------|
| `QrCodeService::generateForTable()` calls `$table->hall->branch->restaurant_id` — this is a 3-level eager-load chain that executes 3 queries if table is not already loaded with hall.branch | MEDIUM |
| `MarketplaceService::nearby()` — the haversine subquery runs inside `whereHas()` which can be inefficient; no distance index | MEDIUM |
| `AdvancedAnalyticsService::popularTables()` — `with('table:id,name,capacity,is_vip')` inside a grouped query is correct but `is_vip` column existence on tables should be verified | LOW |
| `WaitingListService::reorderPositions()` — individual update per entry in a loop; N queries for N waiting entries | MEDIUM |

---

## Performance Risks

1. **Haversine in SQL** — `MarketplaceService::nearby()` uses inline Haversine via raw SQL. Performant for small datasets but will not scale without spatial indexes (MySQL SPATIAL INDEX, PostGIS, or a dedicated geosearch service).

2. **Analytics Full Table Scans** — Analytics queries on `orders` and `reservations` with date range filters will degrade without proper partitioning or read replicas at scale.

3. **Waiting List Position Reorder** — `reorderPositions()` updates each waiting entry individually in a loop inside a transaction. For busy branches this is safe but slow.

4. **Order Total Recalculation** — `Order::recalculateTotals()` runs a `SUM` query on `order_items` every time it's called. No caching.

---

## Hardcoded Values (Schema-Level)

- VAT hardcoded at 14% in `Order::recalculateTotals()` and `PaymentService::generateInvoice()`. This should be configurable per country/restaurant.
- Loyalty: 1 point per EGP, 100 points = 10 EGP. Hardcoded constants.
- Waiting list estimate: 20 minutes per position. Hardcoded.

---

## Soft Delete Consistency

Soft deletes are correctly applied to: restaurants, reservations, menu categories, menu items, payments, invoices, orders, coupons, events.

NOT soft-deleted (hard delete): branches, halls, tables, users, reviews, staff profiles. This means deleting a branch permanently removes its data. For a production SaaS this is risky — historical reservation data for deleted branches is lost.

---

## Overall Database Score: 72/100

**Strengths:** Index strategy, FK design, normalization, audit tables
**Weaknesses:** Duplicate migration bug (must fix before any deployment), missing geo-indexing, hardcoded business rules, incomplete soft delete strategy
