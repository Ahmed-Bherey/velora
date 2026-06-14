# Feature Audit
**Generated:** 2026-06-11  
**Evidence source:** Direct code inspection of all services, controllers, models, migrations, and tests.

---

## Legend

| Symbol   | Meaning                                                           |
|----------|-------------------------------------------------------------------|
| COMPLETE | Feature is fully coded, routed, and tested                        |
| PARTIAL  | Core logic exists but critical gaps remain                        |
| STUB     | Skeleton/placeholder exists; no real logic                        |
| MISSING  | No code exists anywhere in the project                            |

---

## AUTHENTICATION

| Feature             | Status   | Evidence & Notes |
|---------------------|----------|------------------|
| Registration        | COMPLETE | `AuthService::register()` creates user, assigns CUSTOMER role, fires `Registered` event (triggers email verification via Laravel). FormRequest validates input. Tested. |
| Login               | COMPLETE | `AuthService::login()` with credential check, revokes old tokens (single-device), returns Sanctum token. Tested. |
| Logout              | COMPLETE | Deletes current access token. |
| Password Reset      | COMPLETE | `forgotPassword()` and `resetPassword()` use Laravel's built-in `Password::sendResetLink` / `Password::reset`. Tested. |
| Email Verification  | PARTIAL  | `event(new Registered($user))` fires on register which triggers Laravel's built-in verification email. However, no `/email/verify` route is defined in `routes/api.php`, no `EnsureEmailIsVerified` middleware is applied to any route, and there is no `verify=true` check on login. The mechanism is triggered but not enforced. |
| Sanctum             | COMPLETE | `auth:sanctum` middleware on all protected routes. Channels use Sanctum guard. |
| Roles               | COMPLETE | Spatie permission package with 4 roles: super-admin, restaurant-owner, restaurant-manager, customer. `RoleMiddleware` exists. Seeder fully populated. |
| Permissions         | PARTIAL  | Permissions are defined and seeded (27 permissions). However only `ReservationPolicy` and `RestaurantPolicy` actually use them in `$this->authorize()` calls. Most controllers skip permission checks entirely. |

---

## RESTAURANT MANAGEMENT

| Feature       | Status   | Evidence & Notes |
|---------------|----------|------------------|
| Restaurants   | COMPLETE | Full CRUD in `RestaurantController` + `RestaurantService`. Soft deletes, slug auto-generation, owner relationship. Tested. |
| Branches      | COMPLETE | `BranchController` via apiResource. `StoreBranchRequest` validates input. `BranchResource` shapes output. |
| Floors/Halls  | COMPLETE | `HallController` + `HallService`. CRUD, layout endpoint. Tested. |
| Tables        | COMPLETE | `TableController` + `TableService`. CRUD, bulk layout update, position update, status update. `TableShape` enum (rectangle, round, square, oval). Coordinates stored. Tested. |
| Working Hours | PARTIAL  | Working hours stored as JSON on both `restaurants` and `restaurant_branches` tables. `AvailabilityService::getAvailableTimeSlots()` reads them. However, no CRUD endpoint exists to manage working hours independently. No `Branch\UpdateWorkingHoursRequest`. |
| Galleries     | MISSING  | No `gallery` or `restaurant_images` table in any migration. No gallery model, no gallery controller, no gallery endpoints. The Restaurant model has `logo` and `cover_image` string fields only. |

---

## TABLE LAYOUT SYSTEM

| Feature              | Status   | Evidence & Notes |
|----------------------|----------|------------------|
| Table Coordinates    | COMPLETE | `tables` migration has `x_position`, `y_position` columns. `UpdateTablePositionRequest` validates. `TableService::updatePosition()` persists. |
| Table Shapes         | COMPLETE | `TableShape` enum (rectangle, round, square, oval). Stored in `tables.shape`. |
| Hall Layout          | COMPLETE | `HallController::layout()` returns all tables for a hall with coordinates. Bulk layout update via `PUT halls/{hall}/tables/bulk-layout`. |
| Floor Layout         | PARTIAL  | No separate "floor" concept beyond "hall." Floor = Hall in this schema. Multi-floor buildings are modeled as multiple halls, which is acceptable but not explicitly called out. |
| Drag & Drop API      | COMPLETE | `PATCH /halls/{hall}/tables/{table}/position` endpoint exists with proper request validation. Bulk layout endpoint `PUT /halls/{hall}/tables/bulk-layout` enables batch saves after a drag session. |

---

## RESERVATION ENGINE

| Feature                 | Status   | Evidence & Notes |
|-------------------------|----------|------------------|
| Reservation Creation    | COMPLETE | Full DB transaction with `SELECT FOR UPDATE` row-level locking. Conflict detection, capacity check, status validation, guest tracking. DTO pattern. Tested. |
| Reservation Update      | MISSING  | No `update` route or method on `ReservationController`. Customers cannot modify date/time/table after booking. |
| Reservation Cancellation| COMPLETE | Policy-protected cancel with reason. Status machine enforced. Event fired. Tested. |
| Reservation Expiration  | COMPLETE | `ExpireReservationsCommand` + `expirePendingReservations()` in service. Scheduled in Kernel. Tested. |
| No Show Handling        | MISSING  | No `no_show` status in `ReservationStatus` enum. No command or event for no-show detection. |
| Multi Table Booking     | MISSING  | Single `table_id` on reservations. No multi-table reservation support on the standard reservation model. (Group bookings have `group_reservation_tables` pivot but that is a separate `GroupReservation` entity.) |
| Group Booking           | PARTIAL  | `GroupReservation` model + migration + `GroupBookingController` + `EventService`. Pivot table exists. However, the `GroupBookingController` routes are defined **outside** the `auth:sanctum` middleware block in `routes/api.php` (lines 263-272 are after the closing brace on line 261). These routes are **publicly accessible without authentication** — a critical security bug. |
| Double Booking Prevention| COMPLETE | `SELECT FOR UPDATE` lock + overlap query in `ReservationRepository::getConflictingReservations()`. Returns 409 on conflict. Tested. |
| Capacity Validation     | COMPLETE | Checked in `ReservationService::create()` before conflict check. |

---

## ORDER MANAGEMENT

| Feature              | Status   | Evidence & Notes |
|----------------------|----------|------------------|
| Dine In              | COMPLETE | `OrderType::DINE_IN` via `OrderService::create()`. Table assignment optional. |
| Takeaway             | COMPLETE | `OrderType::TAKEAWAY` supported via enum. |
| Delivery             | PARTIAL  | `OrderType::DELIVERY` enum value exists. Delivery fee field on order. However, `DeliveryService` only manages addresses and zones — there is no delivery order tracking, driver assignment, or delivery-specific order flow. |
| Order Workflow       | COMPLETE | `OrderService::transition()` with state machine enforcement via `OrderStatus::canTransitionTo()`. Status history recorded. Timestamps for accepted/ready/completed. Tested. |
| Order Status History | COMPLETE | `order_status_histories` table + `recordStatusHistory()` method. |
| Order Notes          | COMPLETE | `notes` column on orders. Item-level `notes` on `order_items`. |
| Order Options        | PARTIAL  | Variants and addons supported at item level. However, special order-level options (e.g. cutlery, gift wrap, dietary flags) are not modeled. |

---

## MENU MANAGEMENT

| Feature      | Status   | Evidence & Notes |
|--------------|----------|------------------|
| Categories   | COMPLETE | Nested categories (parent_id). Multilingual (name_ar). Image upload to storage. Sort order. CRUD + service. Tested. |
| Items        | COMPLETE | Full rich model: dietary flags (vegan, gluten-free, spicy), prep time, calories, featured flag, SKU, multi-image, soft deletes. CRUD. Tested. |
| Variants     | COMPLETE | `menu_variants` table with default variant, price, sort order. Created via `MenuService::createItem()`. |
| Add-ons      | COMPLETE | `MenuAddonGroup` + `MenuAddon` with min/max selection, required flag. `syncAddonGroup()` in service. |
| Extras       | COMPLETE | Handled through addon groups (e.g. group named "Extras"). Same implementation. |
| Availability | COMPLETE | `menu_availability` table with day-of-week + time range. Created in `MenuService::createItem()`. |

---

## PRE-ORDER SYSTEM

| Feature                  | Status   | Evidence & Notes |
|--------------------------|----------|------------------|
| Reservation + Order Link | COMPLETE | `orders.reservation_id` FK exists. `OrderService::create()` accepts `reservation_id`. Relationship on both models. |
| Prepaid Reservations     | PARTIAL  | `payments.reservation_id` FK exists. `PaymentService::initiate()` accepts a `Reservation`. However, there is no flow that requires payment before confirming a reservation, no `requires_prepayment` flag on reservations, and no prepayment enforcement logic. Infrastructure exists but the workflow is not connected. |

---

## QR SYSTEM

| Feature         | Status   | Evidence & Notes |
|-----------------|----------|------------------|
| Table QR        | COMPLETE | `QrCodeService::generateForTable()`. UUID-based. `updateOrCreate` so permanent per table. Scan counter. |
| Reservation QR  | COMPLETE | `generateForReservation()`. Time-limited to end_time + 1 hour. |
| Menu QR         | COMPLETE | `generateForMenu()`. Permanent per restaurant/branch. |
| QR Validation   | COMPLETE | `scan()` checks `is_active` + `expires_at`. Increments scan count. Returns typed context data. |

**Note:** `qr_image_path` column exists in migration but QrCodeService never generates an actual QR image file — it only creates the database record. Integration with a QR generation library (e.g. `simplesoftwareio/simple-qrcode`) is missing.

---

## WAITING LIST

| Feature           | Status   | Evidence & Notes |
|-------------------|----------|------------------|
| Queue             | COMPLETE | `WaitingListService::join()` with position tracking, duplicate prevention. `getQueueStatus()` returns ordered entries with estimated wait. |
| Promotion Logic   | COMPLETE | `promoteNext()` finds next eligible entry by party size. Marks as `notified`. Position reordering. |
| Notifications     | STUB     | `promoteNext()` has `// TODO: dispatch notification to customer` comment. No notification is actually sent. This is the core value of a waiting list — silently omitted. |

---

## PAYMENTS

| Feature        | Status   | Evidence & Notes |
|----------------|----------|------------------|
| Payment Entity | COMPLETE | `Payment` model, migration with payment_number, status enum, gateway tracking, soft deletes. |
| Transactions   | COMPLETE | `payment_logs` table. `PaymentLog` model. Every payment event is logged. |
| Refunds        | PARTIAL  | `Refund` model + migration. `PaymentService::refund()` creates refund record and marks as `processed`. However, no actual gateway refund API call is made — it's simulated. Comment in code: "In production: call gateway refund API here." |
| Invoices       | PARTIAL  | `Invoice` model + migration. `generateInvoice()` in PaymentService creates an invoice on payment confirmation. But tax is hardcoded at 14% with no configuration. No PDF generation, no email delivery, no invoice number validation logic. |
| Paymob         | STUB     | `initiatePaymob()` returns `['payment_key' => null, 'status' => 'pending_integration']`. TODO comment. No API integration. |
| Stripe         | STUB     | `initiateStripe()` returns `['client_secret' => null, 'status' => 'pending_integration']`. TODO comment. No API integration. |
| Fawry          | STUB     | `initiateFawry()` returns `['reference_number' => null, 'status' => 'pending_integration']`. TODO comment. No API integration. |
| Webhooks       | STUB     | `PaymentController::webhook()` exists but has comment: "In production: verify gateway signature". No signature verification, no HMAC check, no IP whitelist — completely insecure. |

---

## PROMOTIONS

| Feature        | Status   | Evidence & Notes |
|----------------|----------|------------------|
| Coupons        | COMPLETE | Full CRUD, `applyCoupon()` with validation, min-order check, per-customer usage limit, `calculateDiscount()`. `recordUsage()` after order. Tested. |
| Promo Codes    | COMPLETE | Coupons are effectively promo codes. `code` field is unique uppercase string. |
| Campaigns      | MISSING  | No campaigns entity. No `campaigns` table. No campaign model or controller. |
| Happy Hour     | PARTIAL  | `HappyHour` model + migration + `getActiveHappyHour()` in service. CRUD endpoints exist. However, happy hour discounts are not applied automatically to orders — there is no order creation hook that checks for active happy hour and applies the discount. Detection works but application is missing. |
| Birthday Offers| STUB     | `BirthdayOffer` model + migration exist. `birthday_offers` table has correct schema. However, there is no `BirthdayOfferService`, no controller, no route, and no logic to check/apply birthday offers at order time. Pure data model, dead code. |

---

## LOYALTY PROGRAM

| Feature           | Status   | Evidence & Notes |
|-------------------|----------|------------------|
| Points            | COMPLETE | `LoyaltyService::awardOrderPoints()` called on order completion. Tier multiplier applied. `LoyaltyAccount::addPoints()` with transaction record. Tested. |
| Rewards           | PARTIAL  | `Reward` model + migration exist with point costs and reward types. `rewards` table schema is solid. However, there is no endpoint or service method to redeem a specific reward. `redeemPoints()` in `LoyaltyService` only converts points to a discount amount — it does not reference the `rewards` catalog. |
| Membership Levels | COMPLETE | Bronze/Silver/Gold/Platinum tiers. `MembershipTier` enum. `getNextTierInfo()` provides progression info. Tier affects points multiplier. |
| Redemption        | PARTIAL  | `redeemPoints()` works for generic discount redemption. No catalog-based reward redemption. |

---

## STAFF MANAGEMENT

| Feature      | Status   | Evidence & Notes |
|--------------|----------|------------------|
| Waiters      | COMPLETE | `StaffRole::WAITER` enum value. `StaffProfile` supports assignment to restaurant/branch. |
| Cashiers     | COMPLETE | `StaffRole::CASHIER` supported. |
| Kitchen Staff| COMPLETE | `StaffRole::KITCHEN_STAFF` supported. |
| Receptionists| COMPLETE | `StaffRole::RECEPTIONIST` supported. |
| Scheduling   | PARTIAL  | `ShiftSchedule` model + migration + `StaffService::createShift()`. However, shift confirmation, actual vs. scheduled tracking, overtime, and attendance are not implemented. |

---

## DELIVERY

| Feature         | Status   | Evidence & Notes |
|-----------------|----------|------------------|
| Delivery Orders | PARTIAL  | `OrderType::DELIVERY` exists. `delivery_fee` on orders. But the order workflow for delivery is identical to dine-in — no delivery-specific status (out-for-delivery), no driver, no estimated time, no real-time tracking. |
| Delivery Zones  | COMPLETE | `DeliveryZone` model + migration. Radius-based zones per branch. CRUD endpoints. |
| Delivery Fees   | COMPLETE | Haversine distance calculation in `DeliveryService::calculateFee()`. Returns zone name, distance, fee, minimum order, estimated minutes. |

---

## REVIEWS

| Feature              | Status   | Evidence & Notes |
|----------------------|----------|------------------|
| Restaurant Reviews   | COMPLETE | `ReviewController`, `ReviewPolicy`, `StoreReviewRequest`. One review per customer per restaurant (unique constraint). Tested. |
| Order Reviews        | MISSING  | No order-level review. Reviews only link to restaurants and optionally to a reservation. No `order_id` on reviews. |
| Rating Aggregation   | COMPLETE | `Restaurant::recalculateRating()` recalculates `average_rating` from all reviews. Called in `ReviewService`. |

---

## MARKETPLACE

| Feature              | Status   | Evidence & Notes |
|----------------------|----------|------------------|
| Discovery / Search   | COMPLETE | `RestaurantController::search()` by name/description. Public endpoint. |
| Featured Restaurants | COMPLETE | `MarketplaceService::featured()` with active/dated listings. |
| Sponsored Listings   | COMPLETE | `MarketplaceService::sponsored()` with type filter. |
| Nearby Restaurants   | COMPLETE | Haversine SQL in `MarketplaceService::nearby()`. Radius-based geospatial query. |

**Note:** Marketplace management (setting budgets, tracking impressions, billing for sponsored slots) is absent. `daily_budget` column exists but is never read or deducted.

---

## SUBSCRIPTIONS

| Feature            | Status   | Evidence & Notes |
|--------------------|----------|------------------|
| Plans              | COMPLETE | `Plan` model + migration. Tiers: basic/professional/enterprise. Monthly/yearly pricing. Limits: max_branches, max_tables, max_users. CRUD-read endpoint. |
| Billing            | STUB     | `SubscriptionService::subscribe()` creates a subscription record but no payment is processed. No integration with any payment gateway for recurring billing. Trial starts at 14 days automatically. |
| Limits             | PARTIAL  | `SubscriptionService::enforceLimit()` checks branches and tables against plan limits. However, this is only called explicitly — it is not enforced as middleware on branch/table creation endpoints. |
| Trial Periods      | COMPLETE | 14-day trial set on `subscribe()`. `trial_ends_at` column. Status starts as `TRIALING`. |
| Feature Restrictions| MISSING | `plans.features` JSON column exists but is never read or enforced. Feature gating (e.g. "analytics requires Professional plan") is not implemented. |

---

## REALTIME

| Feature             | Status   | Evidence & Notes |
|---------------------|----------|------------------|
| Laravel Reverb      | PARTIAL  | Events implement `ShouldBroadcast`. Channel definitions exist in `channels.php` (user, restaurant, hall channels). However, there is no `config/broadcasting.php` override for Reverb, no `BROADCAST_DRIVER=reverb` in `.env.example`, and no Reverb server configuration in the project. Broadcasting infrastructure is coded but the driver is not configured. |
| Broadcasting        | PARTIAL  | 4 broadcastable events: ReservationCreated, ReservationConfirmed, ReservationCancelled, TableStatusChanged. Channel authorization implemented. |
| Reservation Updates | PARTIAL  | 3 of 4 events broadcast reservation status changes. |
| Order Updates       | MISSING  | No order events implement `ShouldBroadcast`. Kitchen/customer do not receive real-time order updates. |

---

## NOTIFICATIONS

| Feature                 | Status   | Evidence & Notes |
|-------------------------|----------|------------------|
| Database Notifications  | COMPLETE | `notifications` table in migration. 4 notification classes send via `->via(['database'])`. `NotificationController` with read/unread management. Listeners wired in EventServiceProvider. |
| Email Notifications     | PARTIAL  | Notification classes call `->via(['database'])` only. Email channel is not included in `via()`. No Mailable classes exist. |
| Push Notification       | MISSING  | No FCM/APNs integration. No `via(['fcm'])` or similar. No push notification channel. |

---

## ANALYTICS

| Feature              | Status   | Evidence & Notes |
|----------------------|----------|------------------|
| Peak Hours           | COMPLETE | `AdvancedAnalyticsService::peakHours()` — hourly grouping with counts. |
| Revenue Per Table    | COMPLETE | Sum of completed orders grouped by table. |
| Revenue Per Branch   | COMPLETE | Sum of completed orders grouped by branch. |
| Customer Retention   | COMPLETE | `customerRetentionRate()` — returning vs total customers with percentage. |
| Repeat Customers     | COMPLETE | `repeatCustomers()` — customers with ≥2 visits. |
| Popular Meals        | COMPLETE | `popularMenuItems()` — order quantity + revenue by item. |

---

## TEST COVERAGE SUMMARY (see TestCoverageAudit.md for detail)

21 feature test files exist. Core reservation, auth, and order flows have meaningful tests. Most extended features (analytics, marketplace, events, staff, delivery) have test files that likely contain skeleton tests.
