# Missing Features Analysis
## Restaurant Reservation Platform — Extension Plan

---

## Existing Features (DO NOT REBUILD)

| Module | Status | Files |
|--------|--------|-------|
| Authentication | ✅ Complete | AuthController, AuthService, AuthDTO |
| Roles & Permissions | ✅ Complete | Spatie RBAC, RolesSeeder |
| Restaurant CRUD | ✅ Complete | RestaurantController, RestaurantService, RestaurantRepository |
| Branch CRUD | ✅ Complete | BranchController, BranchService |
| Hall CRUD | ✅ Complete | HallController, HallService |
| Table Layout | ✅ Complete | TableController, TableService, visual positioning |
| Reservation Engine | ✅ Complete | ReservationService, SELECT FOR UPDATE, overlap detection |
| Availability Engine | ✅ Complete | AvailabilityService, time slots, alternatives |
| Reviews | ✅ Complete | ReviewController, ReviewService, ReviewPolicy |
| Favorites | ✅ Complete | FavoriteController |
| Notifications | ✅ Complete | 4 notification types, DB + Mail channels |
| Real-time (Reverb) | ✅ Complete | 4 broadcast events, 3 channels |
| Basic Analytics | ✅ Complete | DashboardService, DashboardController |
| Scheduler Commands | ✅ Complete | ExpireReservations, SendReminders |

---

## Existing Models
User, Restaurant, RestaurantBranch, Hall, Table, Reservation,
ReservationGuest, Review, FavoriteRestaurant

## Existing Enums
ReservationStatus, TableStatus, TableShape, UserRole, RestaurantStatus

## Existing Repositories
RestaurantRepository, ReservationRepository (+ interfaces)

---

## Missing Modules — Implementation Plan

### MODULE 1 — Menu Management
**Tables:** menu_categories, menu_items, menu_variants, menu_addons, menu_ingredients, menu_availability
**Services:** MenuCategoryService, MenuItemService
**APIs:** CRUD categories, items, variants, addons, availability schedules

### MODULE 2 — Order Management
**Tables:** orders, order_items, order_item_options, order_status_histories, order_payments
**Enums:** OrderStatus, OrderType
**Services:** OrderService
**APIs:** Create/manage orders, status transitions

### MODULE 3 — Pre-Order (Reservation + Food)
**Extension:** Add order_id FK to reservations (or link via reservation_id on orders)
**Services:** PreOrderService
**APIs:** Create reservation with food order attached

### MODULE 4 — QR Ordering
**Tables:** qr_codes
**Services:** QrCodeService
**APIs:** Generate QR per table/reservation/menu, scan endpoint

### MODULE 5 — Waiting List
**Tables:** waiting_lists, waiting_list_entries
**Services:** WaitingListService
**APIs:** Join queue, check position, auto-promote

### MODULE 6 — Payment System
**Tables:** payments, transactions, refunds, invoices, payment_logs
**Enums:** PaymentStatus, PaymentMethod, PaymentGateway
**Services:** PaymentService (abstract gateway pattern)
**APIs:** Initiate payment, webhook, refund, invoice

### MODULE 7 — Promotions
**Tables:** coupons, promo_codes, discount_campaigns, happy_hours, birthday_offers
**Services:** PromotionService, CouponService
**APIs:** CRUD promotions, apply coupon, validate code

### MODULE 8 — Loyalty Program
**Tables:** loyalty_accounts, loyalty_transactions, rewards, membership_tiers
**Enums:** MembershipTier
**Services:** LoyaltyService
**APIs:** Get points, earn, redeem, tier info

### MODULE 9 — Staff Management
**Tables:** staff_profiles, staff_assignments, shift_schedules
**Enums:** StaffRole
**Services:** StaffService
**APIs:** Assign staff, manage shifts

### MODULE 10 — Advanced Analytics
**Services:** AdvancedAnalyticsService
**APIs:** Peak hours, revenue per table/branch, avg duration, popular items

### MODULE 11 — Subscription System
**Tables:** plans, plan_features, subscriptions, billing_cycles
**Enums:** PlanTier, SubscriptionStatus
**Services:** SubscriptionService
**APIs:** Plans list, subscribe, upgrade, billing

### MODULE 12 — Marketplace
**Tables:** featured_listings, sponsored_listings
**Services:** MarketplaceService
**APIs:** Featured restaurants, nearby, sponsored, offers

### MODULE 13 — Delivery Management
**Tables:** delivery_addresses, delivery_zones, delivery_fees
**Services:** DeliveryService
**APIs:** CRUD addresses, zones, calculate fee

### MODULE 14 — Customer Profile Enhancement
**Extension:** Add columns to users or create customer_profiles table
**Services:** CustomerProfileService
**APIs:** Favorite meals, order history, reward history

### MODULE 15 — Events & Group Bookings
**Tables:** events, event_reservations, group_reservations
**Services:** EventService, GroupBookingService
**APIs:** CRUD events, group booking flow

---

## Implementation Order
1. Menu Management (foundation for Orders)
2. Order Management (depends on Menu)
3. Pre-Order (bridges Orders + Reservations)
4. QR Ordering (depends on Orders + Menu)
5. Payment System (needed by Orders)
6. Waiting List (standalone)
7. Promotions (needed by Orders/Payments)
8. Loyalty Program (depends on Orders + Payments)
9. Staff Management (standalone)
10. Delivery Management (extends Orders)
11. Events & Group Bookings (extends Reservations)
12. Customer Profile Enhancement (extends User)
13. Marketplace Features (extends Restaurants)
14. Subscription System (platform-wide)
15. Advanced Analytics (depends on all above)
