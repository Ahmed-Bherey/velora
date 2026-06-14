<?php

namespace App\Providers;

use App\Interfaces\Repositories\ReservationRepositoryInterface;
use App\Interfaces\Repositories\RestaurantRepositoryInterface;
use App\Models\GroupReservation;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\Restaurant;
use App\Models\Review;
use App\Policies\GroupReservationPolicy;
use App\Policies\OrderPolicy;
use App\Policies\PaymentPolicy;
use App\Policies\ReservationPolicy;
use App\Policies\RestaurantPolicy;
use App\Policies\ReviewPolicy;
use App\Repositories\ReservationRepository;
use App\Repositories\RestaurantRepository;
use App\Channels\FirebaseChannel;
use App\Services\FirebaseService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(RestaurantRepositoryInterface::class, RestaurantRepository::class);
        $this->app->bind(ReservationRepositoryInterface::class, ReservationRepository::class);
    }

    public function boot(): void
    {
        // Register the Firebase notification channel under the name 'firebase'.
        Notification::extend('firebase', fn ($app) => new FirebaseChannel($app->make(FirebaseService::class)));

        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        Gate::policy(Restaurant::class, RestaurantPolicy::class);
        Gate::policy(Reservation::class, ReservationPolicy::class);
        Gate::policy(Review::class, ReviewPolicy::class);
        Gate::policy(Order::class, OrderPolicy::class);
        Gate::policy(Payment::class, PaymentPolicy::class);
        Gate::policy(GroupReservation::class, GroupReservationPolicy::class);

        Gate::before(function ($user, $ability) {
            if ($user->hasRole('super-admin')) return true;
        });
    }
}
