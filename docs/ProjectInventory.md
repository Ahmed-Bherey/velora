# Project Inventory
**Generated:** 2026-06-11  
**Auditor:** Principal Software Architect / Technical Auditor  

---

## Summary Counts

| Category              | Count |
|-----------------------|-------|
| Models                | 45    |
| Controllers           | 27    |
| Services              | 23    |
| Repositories          | 2     |
| Repository Interfaces | 2     |
| Form Requests         | 15    |
| API Resources         | 7     |
| Policies              | 4     |
| Events                | 4     |
| Listeners             | 3     |
| Notifications         | 4     |
| Console Commands      | 2     |
| Jobs                  | 0     |
| DTOs                  | 2     |
| Enums                 | 15    |
| Traits                | 2     |
| Exceptions            | 3     |
| Migrations            | 14    |
| Factories             | 7     |
| Seeders               | 2     |
| Feature Tests         | 21    |
| Unit Tests            | 1     |
| Route Files           | 4     |

---

## Models (`app/Models/`)

| Model                  | Purpose                                        |
|------------------------|------------------------------------------------|
| User.php               | Core user entity (customers, staff, owners)    |
| Restaurant.php         | Restaurant entity                              |
| RestaurantBranch.php   | Branch entity                                  |
| Hall.php               | Hall/floor area within a branch                |
| Table.php              | Physical table with coordinates & shape        |
| Reservation.php        | Reservation entity                             |
| ReservationGuest.php   | Additional guests on a reservation             |
| GroupReservation.php   | Multi-table group booking                      |
| Review.php             | Customer review                                |
| FavoriteRestaurant.php | Customer favorites (pivot)                     |
| MenuCategory.php       | Menu category (supports nesting)               |
| MenuItem.php           | Menu item                                      |
| MenuVariant.php        | Item variant (e.g. Small/Large)                |
| MenuAddonGroup.php     | Addon group (e.g. Extras, Sauces)              |
| MenuAddon.php          | Individual addon                               |
| MenuIngredient.php     | Ingredient with allergen flag                  |
| MenuAvailability.php   | Per-day availability schedule for items        |
| Order.php              | Order entity (dine-in/takeaway/delivery)       |
| OrderItem.php          | Order line item                                |
| OrderItemAddon.php     | Addon line on an order item                    |
| OrderStatusHistory.php | Audit trail for order status changes           |
| Payment.php            | Payment entity                                 |
| PaymentLog.php         | Payment event log                              |
| Refund.php             | Refund entity                                  |
| Invoice.php            | Invoice entity                                 |
| QrCode.php             | QR code (table/reservation/menu)               |
| WaitingList.php        | Waiting list per branch/date                   |
| WaitingListEntry.php   | Individual waiting list entry                  |
| Coupon.php             | Discount coupon                                |
| CouponUsage.php        | Coupon usage tracking                          |
| HappyHour.php          | Happy hour promotion                           |
| BirthdayOffer.php      | Birthday discount offer                        |
| LoyaltyAccount.php     | Customer loyalty account                       |
| LoyaltyTransaction.php | Loyalty points transaction log                 |
| Reward.php             | Redeemable reward definition                   |
| StaffProfile.php       | Staff assignment/profile                       |
| ShiftSchedule.php      | Staff shift scheduling                         |
| Event.php              | Restaurant event                               |
| EventRegistration.php  | Customer event registration                    |
| Plan.php               | Subscription plan definition                   |
| Subscription.php       | Restaurant subscription                        |
| DeliveryAddress.php    | Customer delivery address                      |
| DeliveryZone.php       | Branch delivery zone with fee/radius           |
| FeaturedListing.php    | Marketplace featured/sponsored listing         |
| CustomerNote.php       | Staff notes on a customer                      |

---

## Controllers (`app/Http/Controllers/`)

| Controller                                              | Scope              |
|---------------------------------------------------------|--------------------|
| Api/V1/Auth/AuthController.php                         | Auth               |
| Api/V1/RestaurantController.php                        | Restaurant CRUD    |
| Api/V1/BranchController.php                            | Branch CRUD        |
| Api/V1/HallController.php                              | Hall CRUD          |
| Api/V1/TableController.php                             | Table CRUD/Layout  |
| Api/V1/ReservationController.php                       | Reservations       |
| Api/V1/AvailabilityController.php                      | Availability       |
| Api/V1/Menu/MenuController.php                         | Menu Management    |
| Api/V1/Order/OrderController.php                       | Order Management   |
| Api/V1/Payment/PaymentController.php                   | Payments           |
| Api/V1/QrCodeController.php                            | QR Codes           |
| Api/V1/WaitingList/WaitingListController.php           | Waiting List       |
| Api/V1/Promotion/PromotionController.php               | Coupons/Promotions |
| Api/V1/Loyalty/LoyaltyController.php                   | Loyalty Program    |
| Api/V1/Staff/StaffController.php                       | Staff Management   |
| Api/V1/Event/EventController.php                       | Events             |
| Api/V1/Event/GroupBookingController.php                | Group Bookings     |
| Api/V1/Delivery/DeliveryController.php                 | Delivery           |
| Api/V1/Marketplace/MarketplaceController.php           | Marketplace        |
| Api/V1/SubscriptionController.php                      | Subscriptions      |
| Api/V1/AdvancedAnalyticsController.php                 | Analytics          |
| Api/V1/Customer/CustomerProfileController.php          | Customer Profile   |
| Api/V1/Customer/FavoriteController.php                 | Favorites          |
| Api/V1/Customer/ReviewController.php                   | Reviews            |
| Api/V1/NotificationController.php                      | Notifications      |
| Api/V1/Admin/DashboardController.php                   | Admin Dashboard    |
| Controller.php                                         | Base controller    |

---

## Services (`app/Services/`)

AuthService, AvailabilityService, BranchService, DashboardService, HallService,
ReservationService, RestaurantService, ReviewService, TableService, MenuService,
OrderService, PaymentService, QrCodeService, WaitingListService, PromotionService,
LoyaltyService, StaffService, EventService, SubscriptionService,
AdvancedAnalyticsService, MarketplaceService, DeliveryService (23 files total)

> **BUG NOTE:** `MarketplaceService.php` contains TWO class definitions (`MarketplaceService` AND a duplicate `DeliveryService`). This is a PHP parse error — PHP only allows one class per file. This file will break if PHP strict mode or an opcode cacher processes it.

---

## Repositories (`app/Repositories/`)

- ReservationRepository.php
- RestaurantRepository.php

## Repository Interfaces (`app/Interfaces/Repositories/`)

- ReservationRepositoryInterface.php
- RestaurantRepositoryInterface.php

---

## Form Requests (`app/Http/Requests/`)

Auth\ChangePasswordRequest, Auth\LoginRequest, Auth\RegisterRequest, Auth\UpdateProfileRequest,
Branch\StoreBranchRequest, Hall\StoreHallRequest,
Reservation\CancelReservationRequest, Reservation\StoreReservationRequest,
Restaurant\StoreRestaurantRequest, Restaurant\UpdateRestaurantRequest,
Review\StoreReviewRequest, Review\UpdateReviewRequest,
Table\BulkUpdateLayoutRequest, Table\StoreTableRequest, Table\UpdateTablePositionRequest

> **Gap:** No FormRequest classes for Menu, Order, Payment, Loyalty, Promotion, Staff, Delivery, Subscription, Events, Analytics, or Marketplace endpoints. Validation is inline in controllers/services for most of the system.

---

## API Resources (`app/Http/Resources/`)

Hall\HallResource, Reservation\ReservationResource,
Restaurant\BranchResource, Restaurant\RestaurantResource,
Review\ReviewResource, Table\TableResource, User\UserResource

> **Gap:** No Resources for Menu, Order, Payment, Loyalty, Promotion, Staff, Delivery, or Subscription. Raw model/collection responses are returned for ~70% of endpoints.

---

## Policies (`app/Policies/`)

- ReservationPolicy.php — full CRUD + confirm + check-in
- RestaurantPolicy.php — ownership checks
- ReviewPolicy.php — ownership checks
- OrderPolicy.php — basic

> **Gap:** No policies for Menu, Payment, Staff, Subscription, Loyalty, Promotions, Events, Delivery, Analytics, or Marketplace.

---

## Events (`app/Events/`)

- ReservationCancelled.php — broadcasts to user + restaurant channel
- ReservationConfirmed.php — broadcasts
- ReservationCreated.php — broadcasts (implements ShouldBroadcast)
- TableStatusChanged.php — broadcasts

## Listeners (`app/Listeners/`)

- SendReservationCancelledNotification.php
- SendReservationConfirmedNotification.php
- SendReservationCreatedNotification.php

## Notifications (`app/Notifications/`)

- ReservationCancelledNotification.php
- ReservationConfirmedNotification.php
- ReservationCreatedNotification.php
- ReservationReminderNotification.php

> **Gap:** No order-related, payment, or loyalty notifications wired up.

---

## Console Commands (`app/Console/Commands/`)

- ExpireReservationsCommand.php
- SendReservationRemindersCommand.php

---

## Jobs (`app/Jobs/`)

**None.** No background job classes exist despite the jobs table being created.

---

## DTOs (`app/DTOs/`)

- Auth\RegisterDTO.php
- Reservation\CreateReservationDTO.php

---

## Enums (`app/Enums/`)

ReservationStatus, RestaurantStatus, TableShape, TableStatus, UserRole,
MenuItemStatus, OrderStatus, OrderType, PaymentStatus, PaymentGateway,
MembershipTier, StaffRole, PlanTier, DiscountType, SubscriptionStatus

---

## Migrations (`database/migrations/`)

| File                                              | Tables Created                                                    |
|---------------------------------------------------|-------------------------------------------------------------------|
| 0001_01_01_000000_create_users_table.php          | users, password_reset_tokens, sessions                           |
| 0001_01_01_000001_create_cache_table.php          | cache, cache_locks                                               |
| 0001_01_01_000002_create_jobs_table.php           | jobs, job_batches, failed_jobs                                   |
| 2024_01_01_000001_create_users_table.php          | **DUPLICATE** users table — collision risk                       |
| 2024_01_01_000002_create_restaurants_table.php    | restaurants                                                      |
| 2024_01_01_000003_create_restaurant_branches_table| restaurant_branches                                              |
| 2024_01_01_000004_create_halls_table.php          | halls                                                            |
| 2024_01_01_000005_create_tables_table.php         | tables                                                           |
| 2024_01_01_000006_create_reservations_table.php   | reservations + indexes                                           |
| 2024_01_01_000007_create_supporting_tables.php    | reservation_guests, reviews, favorite_restaurants, notifications |
| 2024_02_01_000001_create_menu_tables.php          | menu_categories, menu_items, menu_variants, addon_groups, addons, ingredients, availability |
| 2024_02_01_000002_create_order_tables.php         | orders, order_items, order_item_addons, order_status_histories   |
| 2024_02_01_000003_create_qr_waiting_payment_tables| qr_codes, waiting_lists/entries, payments, payment_logs, refunds, invoices |
| 2024_02_01_000004_create_extended_tables.php      | coupons, coupon_usages, happy_hours, birthday_offers, loyalty_accounts/transactions, rewards, staff_profiles, shift_schedules, events, event_registrations, group_reservations, delivery_addresses/zones, plans, subscriptions, featured_listings, customer_notes, customer_favorite_meals |

> **Critical Bug:** `2024_01_01_000001_create_users_table.php` will conflict with `0001_01_01_000000_create_users_table.php`. Running `php artisan migrate` will fail with "table already exists" unless one is deleted.

---

## Factories (`database/factories/`)

HallFactory, ReservationFactory, RestaurantBranchFactory, RestaurantFactory,
TableFactory, UserFactory, OrderFactory

> **Gap:** No factories for MenuItem, Payment, Coupon, LoyaltyAccount, Staff, Subscription, DeliveryZone, Event. Tests that require these models create them manually inline.

---

## Seeders (`database/seeders/`)

- RolesAndPermissionsSeeder.php — full roles + permissions via spatie/permission
- DatabaseSeeder.php — calls RolesAndPermissionsSeeder

---

## Tests (`tests/`)

**Feature Tests (21):**
AuthTest, AvailabilityTest, HallTest, ReservationTest, RestaurantTest, TableTest,
MenuTest, OrderTest, PaymentTest, LoyaltyTest, PromotionTest, WaitingListTest,
SubscriptionTest, EventTest, AnalyticsTest, StaffTest, DeliveryTest, QrCodeTest,
MarketplaceTest, ExampleTest (x2)

**Unit Tests (1):**
Unit\ExampleTest (placeholder only)
