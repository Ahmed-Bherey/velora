<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\Restaurant;
use App\Models\Subscription;
use App\Services\SubscriptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SubscriptionController extends Controller
{
    public function __construct(private readonly SubscriptionService $subscriptionService) {}

    public function plans(): JsonResponse
    {
        return ApiResponse::success($this->subscriptionService->listPlans(), 'Subscription plans retrieved.');
    }

    public function current(Restaurant $restaurant): JsonResponse
    {
        $subscription = $this->subscriptionService->getActive($restaurant);
        return ApiResponse::success($subscription, $subscription ? 'Active subscription retrieved.' : 'No active subscription.');
    }

    public function subscribe(Request $request, Restaurant $restaurant): JsonResponse
    {
        $this->authorize('update', $restaurant);

        $data = $request->validate([
            'plan_id'       => ['required', 'integer', 'exists:plans,id'],
            'billing_cycle' => ['required', 'in:monthly,yearly'],
        ]);

        $plan         = Plan::findOrFail($data['plan_id']);
        $subscription = $this->subscriptionService->subscribe($restaurant, $plan, $data['billing_cycle']);

        return ApiResponse::created($subscription->load('plan'), 'Subscribed successfully. 14-day free trial started.');
    }

    public function upgrade(Request $request, Restaurant $restaurant): JsonResponse
    {
        $this->authorize('update', $restaurant);

        $data = $request->validate([
            'plan_id'       => ['required', 'integer', 'exists:plans,id'],
            'billing_cycle' => ['nullable', 'in:monthly,yearly'],
        ]);

        $plan         = Plan::findOrFail($data['plan_id']);
        $subscription = $this->subscriptionService->upgrade($restaurant, $plan);

        return ApiResponse::success($subscription->load('plan'), 'Plan upgraded successfully.');
    }

    public function cancel(Request $request, Restaurant $restaurant): JsonResponse
    {
        $this->authorize('update', $restaurant);

        $subscription = $this->subscriptionService->getActive($restaurant);

        if (!$subscription) {
            return ApiResponse::error('No active subscription to cancel.', null, 404);
        }

        $updated = $this->subscriptionService->cancel($subscription);
        return ApiResponse::success($updated, 'Subscription cancelled. Access continues until period end.');
    }
}
