<?php

namespace App\Services;

use App\Enums\SubscriptionStatus;
use App\Models\Plan;
use App\Models\Restaurant;
use App\Models\Subscription;
use Illuminate\Database\Eloquent\Collection;

class SubscriptionService
{
    public function listPlans(): Collection
    {
        return Plan::where('is_active', true)->orderBy('sort_order')->get();
    }

    public function subscribe(Restaurant $restaurant, Plan $plan, string $billingCycle = 'monthly'): Subscription
    {
        // Cancel any existing active subscription
        Subscription::where('restaurant_id', $restaurant->id)
            ->whereIn('status', [SubscriptionStatus::ACTIVE->value, SubscriptionStatus::TRIALING->value])
            ->update(['status' => SubscriptionStatus::CANCELLED->value, 'cancelled_at' => now()]);

        $price = $billingCycle === 'yearly' ? $plan->price_yearly : $plan->price_monthly;

        return Subscription::create([
            'restaurant_id'        => $restaurant->id,
            'plan_id'              => $plan->id,
            'status'               => SubscriptionStatus::TRIALING,
            'billing_cycle'        => $billingCycle,
            'amount'               => $price,
            'trial_ends_at'        => now()->addDays(14),
            'current_period_start' => now(),
            'current_period_end'   => $billingCycle === 'yearly' ? now()->addYear() : now()->addMonth(),
        ]);
    }

    public function upgrade(Restaurant $restaurant, Plan $plan): Subscription
    {
        return $this->subscribe($restaurant, $plan);
    }

    public function cancel(Subscription $subscription): Subscription
    {
        $subscription->update([
            'status'       => SubscriptionStatus::CANCELLED,
            'cancelled_at' => now(),
        ]);

        return $subscription->fresh();
    }

    public function getActive(Restaurant $restaurant): ?Subscription
    {
        return Subscription::where('restaurant_id', $restaurant->id)
            ->whereIn('status', [SubscriptionStatus::ACTIVE->value, SubscriptionStatus::TRIALING->value])
            ->with('plan')
            ->latest()
            ->first();
    }

    public function enforceLimit(Restaurant $restaurant, string $resource): void
    {
        $subscription = $this->getActive($restaurant);
        if (!$subscription) {
            throw new \InvalidArgumentException('No active subscription. Please subscribe to a plan.');
        }

        $plan = $subscription->plan;

        match ($resource) {
            'branch' => $this->checkLimit($restaurant->branches()->count(), $plan->max_branches, 'branches'),
            'table'  => $this->checkLimit(
                \App\Models\Table::whereHas('hall.branch', fn ($q) => $q->where('restaurant_id', $restaurant->id))->count(),
                $plan->max_tables, 'tables'
            ),
            default => null,
        };
    }

    private function checkLimit(int $current, int $max, string $resource): void
    {
        if ($current >= $max) {
            throw new \InvalidArgumentException("Your plan allows a maximum of {$max} {$resource}. Please upgrade.");
        }
    }
}
