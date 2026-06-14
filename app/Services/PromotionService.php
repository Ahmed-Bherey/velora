<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\HappyHour;
use App\Models\Order;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

class PromotionService
{
    /**
     * Validate and apply a coupon to an order.
     * Returns the discount amount.
     */
    public function applyCoupon(string $code, User $customer, float $orderTotal, ?int $restaurantId = null): array
    {
        $coupon = Coupon::where('code', strtoupper($code))
            ->where(fn ($q) => $q->whereNull('restaurant_id')->orWhere('restaurant_id', $restaurantId))
            ->first();

        if (!$coupon || !$coupon->isValid()) {
            throw ValidationException::withMessages(['coupon_code' => ['This coupon code is invalid or expired.']]);
        }

        if ($orderTotal < $coupon->minimum_order_amount) {
            throw ValidationException::withMessages(['coupon_code' => [
                "Minimum order amount for this coupon is {$coupon->minimum_order_amount}."
            ]]);
        }

        // Check per-customer usage
        $usageCount = CouponUsage::where('coupon_id', $coupon->id)
            ->where('customer_id', $customer->id)
            ->count();

        if ($usageCount >= $coupon->usage_per_customer) {
            throw ValidationException::withMessages(['coupon_code' => ['You have already used this coupon the maximum number of times.']]);
        }

        $discount = $coupon->calculateDiscount($orderTotal);

        return [
            'coupon'          => $coupon,
            'discount_amount' => $discount,
            'final_total'     => max(0, $orderTotal - $discount),
        ];
    }

    /**
     * Record coupon usage after order is placed.
     */
    public function recordUsage(Coupon $coupon, User $customer, Order $order, float $discountAmount): void
    {
        CouponUsage::create([
            'coupon_id'       => $coupon->id,
            'customer_id'     => $customer->id,
            'order_id'        => $order->id,
            'discount_amount' => $discountAmount,
        ]);

        $coupon->increment('used_count');
    }

    /**
     * Check if a happy hour is active for a restaurant right now.
     */
    public function getActiveHappyHour(int $restaurantId): ?HappyHour
    {
        return HappyHour::where('restaurant_id', $restaurantId)
            ->where('is_active', true)
            ->get()
            ->first(fn ($hh) => $hh->isActiveNow());
    }

    public function listCoupons(int $restaurantId, int $perPage = 20): LengthAwarePaginator
    {
        return Coupon::where('restaurant_id', $restaurantId)->latest()->paginate($perPage);
    }

    public function createCoupon(array $data): Coupon
    {
        $data['code'] = strtoupper($data['code']);
        return Coupon::create($data);
    }

    public function updateCoupon(Coupon $coupon, array $data): Coupon
    {
        if (isset($data['code'])) $data['code'] = strtoupper($data['code']);
        $coupon->update($data);
        return $coupon->fresh();
    }

    public function listHappyHours(int $restaurantId)
    {
        return HappyHour::where('restaurant_id', $restaurantId)->get();
    }
}
