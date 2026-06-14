<?php

use App\Http\Controllers\Api\V1\Admin\DashboardController;
use App\Http\Controllers\Api\V1\AdvancedAnalyticsController;
use App\Http\Controllers\Api\V1\Auth\AuthController;
use App\Http\Controllers\Api\V1\AvailabilityController;
use App\Http\Controllers\Api\V1\BranchController;
use App\Http\Controllers\Api\V1\Customer\CustomerProfileController;
use App\Http\Controllers\Api\V1\Customer\FavoriteController;
use App\Http\Controllers\Api\V1\Customer\ReviewController;
use App\Http\Controllers\Api\V1\Delivery\DeliveryController;
use App\Http\Controllers\Api\V1\Event\EventController;
use App\Http\Controllers\Api\V1\HallController;
use App\Http\Controllers\Api\V1\Loyalty\LoyaltyController;
use App\Http\Controllers\Api\V1\Marketplace\MarketplaceController;
use App\Http\Controllers\Api\V1\Menu\MenuController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\Order\OrderController;
use App\Http\Controllers\Api\V1\Payment\PaymentController;
use App\Http\Controllers\Api\V1\Promotion\PromotionController;
use App\Http\Controllers\Api\V1\QrCodeController;
use App\Http\Controllers\Api\V1\ReservationController;
use App\Http\Controllers\Api\V1\RestaurantController;
use App\Http\Controllers\Api\V1\Staff\StaffController;
use App\Http\Controllers\Api\V1\SubscriptionController;
use App\Http\Controllers\Api\V1\TableController;
use App\Http\Controllers\Api\V1\DeviceTokenController;
use App\Http\Controllers\Api\V1\WaitingList\WaitingListController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {

    // ── Public Auth ──────────────────────────────────────
    Route::prefix('auth')->middleware('throttle:60,1')->group(function () {
        Route::post('register',        [AuthController::class, 'register'])->middleware('throttle:10,1');
        Route::post('login',           [AuthController::class, 'login'])->middleware('throttle:10,1');
        Route::post('forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:5,1');
        Route::post('reset-password',  [AuthController::class, 'resetPassword']);
    });

    // ── Email Verification ────────────────────────────────
    Route::get('email/verify/{id}/{hash}', [AuthController::class, 'verifyEmail'])
        ->middleware(['signed'])
        ->name('verification.verify');
    Route::middleware('auth:sanctum')->post('email/verification-notification', [AuthController::class, 'resendVerification'])
        ->middleware('throttle:3,1')
        ->name('verification.send');

    // ── Public Read ──────────────────────────────────────
    Route::get('restaurants/search',            [RestaurantController::class, 'search']);
    Route::get('restaurants',                   [RestaurantController::class, 'index']);
    Route::get('restaurants/{restaurant:slug}', [RestaurantController::class, 'show']);
    Route::get('restaurants/{restaurant}/reviews', [ReviewController::class, 'index']);

    Route::prefix('availability')->group(function () {
        Route::get('tables',       [AvailabilityController::class, 'availableTables']);
        Route::get('time-slots',   [AvailabilityController::class, 'availableTimeSlots']);
        Route::get('alternatives', [AvailabilityController::class, 'alternatives']);
    });

    Route::get('restaurants/{restaurant}/menu',                      [MenuController::class, 'items']);
    Route::get('restaurants/{restaurant}/menu/categories',           [MenuController::class, 'categories']);
    Route::get('restaurants/{restaurant}/menu/items/{item}',         [MenuController::class, 'showItem']);

    Route::get('events',         [EventController::class, 'index']);
    Route::get('events/{event}', [EventController::class, 'show']);

    Route::get('marketplace/featured',  [MarketplaceController::class, 'featured']);
    Route::get('marketplace/sponsored', [MarketplaceController::class, 'sponsored']);
    Route::get('marketplace/nearby',    [MarketplaceController::class, 'nearby']);

    Route::get('plans', [SubscriptionController::class, 'plans']);
    Route::get('qr/scan/{uuid}', [QrCodeController::class, 'scan']);
    Route::post('payments/webhook',        [PaymentController::class, 'webhook']);
    Route::post('payments/webhook/paymob', [PaymentController::class, 'paymobWebhook']);

    // ── Authenticated ────────────────────────────────────
    Route::middleware('auth:sanctum')->group(function () {

        Route::prefix('auth')->group(function () {
            Route::post('logout',          [AuthController::class, 'logout']);
            Route::get('profile',          [AuthController::class, 'profile']);
            Route::put('profile',          [AuthController::class, 'updateProfile']);
            Route::post('change-password', [AuthController::class, 'changePassword']);
            Route::delete('account',       [AuthController::class, 'deleteAccount']);
        });

        // ── Device Tokens (FCM Push) ──────────────────
        Route::prefix('device-tokens')->group(function () {
            Route::post('/', [DeviceTokenController::class, 'register']);
            Route::delete('/', [DeviceTokenController::class, 'deregister']);
        });

        Route::prefix('notifications')->group(function () {
            Route::get('/',          [NotificationController::class, 'index']);
            Route::get('unread-count', [NotificationController::class, 'unreadCount']);
            Route::post('{id}/read', [NotificationController::class, 'markAsRead']);
            Route::post('read-all',  [NotificationController::class, 'markAllAsRead']);
        });

        // Core Restaurant CRUD
        Route::post('restaurants',               [RestaurantController::class, 'store']);
        Route::put('restaurants/{restaurant}',   [RestaurantController::class, 'update']);
        Route::delete('restaurants/{restaurant}', [RestaurantController::class, 'destroy']);
        Route::apiResource('restaurants.branches', BranchController::class);
        Route::patch('restaurants/{restaurant}/branches/{branch}/working-hours', [BranchController::class, 'updateWorkingHours']);

        Route::prefix('branches/{branch}')->group(function () {
            Route::apiResource('halls', HallController::class);
        });
        Route::get('halls/{hall}/layout', [HallController::class, 'layout']);

        Route::prefix('halls/{hall}')->group(function () {
            Route::put('tables/bulk-layout',         [TableController::class, 'bulkUpdateLayout']);
            Route::apiResource('tables', TableController::class);
            Route::patch('tables/{table}/position', [TableController::class, 'updatePosition']);
            Route::patch('tables/{table}/status',   [TableController::class, 'updateStatus']);
        });

        Route::prefix('reservations')->group(function () {
            Route::get('my',                      [ReservationController::class, 'myReservations']);
            Route::post('/',                      [ReservationController::class, 'store']);
            Route::get('{reservation}',           [ReservationController::class, 'show']);
            Route::put('{reservation}',           [ReservationController::class, 'update']);
            Route::patch('{reservation}',         [ReservationController::class, 'update']);
            Route::post('{reservation}/cancel',   [ReservationController::class, 'cancel']);
            Route::post('{reservation}/confirm',  [ReservationController::class, 'confirm']);
            Route::post('{reservation}/check-in', [ReservationController::class, 'checkIn']);
            Route::post('{reservation}/no-show',  [ReservationController::class, 'noShow']);
        });
        Route::get('restaurants/{restaurant}/reservations', [ReservationController::class, 'restaurantReservations']);

        Route::post('restaurants/{restaurant}/reviews', [ReviewController::class, 'store']);
        Route::put('reviews/{review}',    [ReviewController::class, 'update']);
        Route::delete('reviews/{review}', [ReviewController::class, 'destroy']);

        Route::prefix('favorites')->group(function () {
            Route::get('/',               [FavoriteController::class, 'index']);
            Route::post('{restaurant}',   [FavoriteController::class, 'store']);
            Route::delete('{restaurant}', [FavoriteController::class, 'destroy']);
        });

        // ── Menu Management ───────────────────────────────
        Route::prefix('restaurants/{restaurant}/menu')->group(function () {
            Route::post('categories',                [MenuController::class, 'storeCategory']);
            Route::put('categories/{category}',      [MenuController::class, 'updateCategory']);
            Route::delete('categories/{category}',   [MenuController::class, 'destroyCategory']);
            Route::post('items',                     [MenuController::class, 'storeItem']);
            Route::put('items/{item}',               [MenuController::class, 'updateItem']);
            Route::delete('items/{item}',            [MenuController::class, 'destroyItem']);
            Route::post('items/{item}/addon-groups', [MenuController::class, 'syncAddonGroup']);
        });

        // ── Orders ────────────────────────────────────────
        Route::prefix('orders')->group(function () {
            Route::post('/',                  [OrderController::class, 'store']);
            Route::get('my',                  [OrderController::class, 'myOrders']);
            Route::get('{order}',             [OrderController::class, 'show']);
            Route::post('{order}/transition', [OrderController::class, 'transition']);
            Route::post('{order}/cancel',     [OrderController::class, 'cancel']);
        });
        Route::get('restaurants/{restaurant}/orders', [OrderController::class, 'restaurantOrders']);

        // ── Payments ──────────────────────────────────────
        Route::prefix('payments')->group(function () {
            Route::post('initiate',           [PaymentController::class, 'initiate']);
            Route::post('{payment}/refund',   [PaymentController::class, 'refund']);
            Route::get('my',                  [PaymentController::class, 'myPayments']);
        });

        // ── QR Codes ──────────────────────────────────────
        Route::prefix('qr')->group(function () {
            Route::post('table/{table}',             [QrCodeController::class, 'generateForTable']);
            Route::post('reservation/{reservation}', [QrCodeController::class, 'generateForReservation']);
            Route::post('menu/{restaurant}',         [QrCodeController::class, 'generateForMenu']);
        });

        // ── Waiting List ──────────────────────────────────
        Route::prefix('waiting-list')->group(function () {
            Route::get('status',         [WaitingListController::class, 'status']);
            Route::post('join',          [WaitingListController::class, 'join']);
            Route::post('{entry}/cancel', [WaitingListController::class, 'cancel']);
            Route::post('promote-next',  [WaitingListController::class, 'promoteNext']);
        });

        // ── Promotions ────────────────────────────────────
        Route::prefix('restaurants/{restaurant}/promotions')->group(function () {
            Route::get('coupons',            [PromotionController::class, 'indexCoupons']);
            Route::post('coupons',           [PromotionController::class, 'storeCoupon']);
            Route::put('coupons/{coupon}',   [PromotionController::class, 'updateCoupon']);
            Route::delete('coupons/{coupon}', [PromotionController::class, 'destroyCoupon']);
            Route::get('happy-hours',        [PromotionController::class, 'indexHappyHours']);
            Route::post('happy-hours',       [PromotionController::class, 'storeHappyHour']);
            Route::get('happy-hour/active',  [PromotionController::class, 'activeHappyHour']);
        });
        Route::post('coupons/validate', [PromotionController::class, 'validateCoupon']);

        // ── Loyalty ───────────────────────────────────────
        Route::prefix('loyalty')->group(function () {
            Route::get('account',       [LoyaltyController::class, 'account']);
            Route::post('redeem',       [LoyaltyController::class, 'redeem']);
            Route::get('transactions',  [LoyaltyController::class, 'transactions']);
        });

        // ── Staff ─────────────────────────────────────────
        Route::prefix('restaurants/{restaurant}/staff')->group(function () {
            Route::get('/',          [StaffController::class, 'index']);
            Route::post('assign',    [StaffController::class, 'assign']);
            Route::put('{staff}',    [StaffController::class, 'update']);
            Route::delete('{staff}', [StaffController::class, 'remove']);
        });
        Route::get('staff/shifts',               [StaffController::class, 'shifts']);
        Route::post('staff/{staff}/shifts',      [StaffController::class, 'createShift']);

        // ── Advanced Analytics ────────────────────────────
        Route::prefix('analytics/{restaurant}')->group(function () {
            Route::get('dashboard',        [AdvancedAnalyticsController::class, 'fullDashboard']);
            Route::get('peak-hours',       [AdvancedAnalyticsController::class, 'peakHours']);
            Route::get('revenue/tables',   [AdvancedAnalyticsController::class, 'revenuePerTable']);
            Route::get('revenue/branches', [AdvancedAnalyticsController::class, 'revenuePerBranch']);
            Route::get('popular-items',    [AdvancedAnalyticsController::class, 'popularItems']);
            Route::get('popular-tables',   [AdvancedAnalyticsController::class, 'popularTables']);
            Route::get('repeat-customers', [AdvancedAnalyticsController::class, 'repeatCustomers']);
            Route::get('retention',        [AdvancedAnalyticsController::class, 'retention']);
            Route::get('avg-duration',     [AdvancedAnalyticsController::class, 'avgDuration']);
        });

        // ── Subscriptions ─────────────────────────────────
        Route::prefix('restaurants/{restaurant}/subscription')->group(function () {
            Route::get('current',  [SubscriptionController::class, 'current']);
            Route::post('/',       [SubscriptionController::class, 'subscribe']);
            Route::put('upgrade',  [SubscriptionController::class, 'upgrade']);
            Route::delete('/',     [SubscriptionController::class, 'cancel']);
        });

        // ── Marketplace ───────────────────────────────────
        Route::post('restaurants/{restaurant}/marketplace/listings', [MarketplaceController::class, 'addFeaturedListing']);

        // ── Delivery ──────────────────────────────────────
        Route::prefix('delivery')->group(function () {
            Route::get('addresses',                      [DeliveryController::class, 'addresses']);
            Route::post('addresses',                     [DeliveryController::class, 'addAddress']);
            Route::put('addresses/{address}',            [DeliveryController::class, 'updateAddress']);
            Route::delete('addresses/{address}',         [DeliveryController::class, 'deleteAddress']);
            Route::get('branches/{branch}/zones',              [DeliveryController::class, 'zones']);
            Route::post('branches/{branch}/zones',             [DeliveryController::class, 'storeZone']);
            Route::put('branches/{branch}/zones/{zone}',       [DeliveryController::class, 'updateZone']);
            Route::post('branches/{branch}/fee-calculator',    [DeliveryController::class, 'calculateFee']);
        });

        // ── Events ────────────────────────────────────────
        Route::prefix('restaurants/{restaurant}/events')->group(function () {
            Route::post('/',         [EventController::class, 'store']);
            Route::put('{event}',    [EventController::class, 'update']);
            Route::delete('{event}', [EventController::class, 'destroy']);
        });
        Route::post('events/{event}/register',                   [EventController::class, 'register']);
        Route::post('event-registrations/{registration}/cancel', [EventController::class, 'cancelRegistration']);
        Route::get('my/event-registrations',                     [EventController::class, 'myRegistrations']);

        // ── Customer Profile Enhancement ──────────────────
        Route::prefix('me')->group(function () {
            Route::get('favorite-meals',              [CustomerProfileController::class, 'favoriteMeals']);
            Route::post('favorite-meals/{item}',      [CustomerProfileController::class, 'addFavoriteMeal']);
            Route::delete('favorite-meals/{item}',    [CustomerProfileController::class, 'removeFavoriteMeal']);
            Route::get('order-history',               [CustomerProfileController::class, 'orderHistory']);
            Route::get('reservation-history',         [CustomerProfileController::class, 'reservationHistory']);
        });
        Route::post('restaurants/{restaurant}/customer-notes', [CustomerProfileController::class, 'storeNote']);
        Route::get('restaurants/{restaurant}/customer-notes',  [CustomerProfileController::class, 'customerNotes']);

        // ── Admin ─────────────────────────────────────────
        Route::prefix('admin')->middleware('role:super-admin')->group(function () {
            Route::get('dashboard',          [DashboardController::class, 'overview']);
            Route::get('stats/reservations', [DashboardController::class, 'reservationStats']);
            Route::get('stats/restaurants',  [DashboardController::class, 'restaurantStats']);
            Route::get('stats/revenue',      [DashboardController::class, 'revenueStats']);
        });

        // ── Group Bookings ────────────────────────────────
        // P0-002 Fix: moved inside auth:sanctum — was previously outside the middleware group.
        Route::prefix('group-bookings')->group(function () {
            Route::post('/',                           [\App\Http\Controllers\Api\V1\Event\GroupBookingController::class, 'store']);
            Route::get('my',                           [\App\Http\Controllers\Api\V1\Event\GroupBookingController::class, 'myGroupBookings']);
            Route::get('{groupReservation}',           [\App\Http\Controllers\Api\V1\Event\GroupBookingController::class, 'show']);
            Route::post('{groupReservation}/confirm',  [\App\Http\Controllers\Api\V1\Event\GroupBookingController::class, 'confirm']);
            Route::post('{groupReservation}/cancel',   [\App\Http\Controllers\Api\V1\Event\GroupBookingController::class, 'cancel']);
        });
        Route::get('restaurants/{restaurant}/group-bookings', [\App\Http\Controllers\Api\V1\Event\GroupBookingController::class, 'index']);
    });
});
