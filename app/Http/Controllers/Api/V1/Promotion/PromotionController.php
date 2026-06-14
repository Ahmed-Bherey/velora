<?php

namespace App\Http\Controllers\Api\V1\Promotion;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\Coupon;
use App\Models\HappyHour;
use App\Models\Restaurant;
use App\Services\PromotionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PromotionController extends Controller
{
    public function __construct(private readonly PromotionService $promotionService) {}

    // ── Coupons ──────────────────────────────────

    public function indexCoupons(Restaurant $restaurant): JsonResponse
    {
        $this->authorize('update', $restaurant);
        return ApiResponse::success($this->promotionService->listCoupons($restaurant->id), 'Coupons retrieved.');
    }

    public function storeCoupon(Request $request, Restaurant $restaurant): JsonResponse
    {
        $this->authorize('update', $restaurant);

        $data = $request->validate([
            'code'                  => ['required', 'string', 'max:50', 'unique:coupons,code'],
            'name'                  => ['required', 'string'],
            'discount_type'         => ['required', 'in:fixed,percentage'],
            'discount_value'        => ['required', 'numeric', 'min:0'],
            'max_discount_amount'   => ['nullable', 'numeric'],
            'minimum_order_amount'  => ['nullable', 'numeric'],
            'usage_limit'           => ['nullable', 'integer', 'min:1'],
            'usage_per_customer'    => ['nullable', 'integer', 'min:1'],
            'is_active'             => ['nullable', 'boolean'],
            'starts_at'             => ['nullable', 'date'],
            'expires_at'            => ['nullable', 'date', 'after:starts_at'],
        ]);

        $data['restaurant_id'] = $restaurant->id;
        $coupon = $this->promotionService->createCoupon($data);

        return ApiResponse::created($coupon, 'Coupon created.');
    }

    public function updateCoupon(Request $request, Restaurant $restaurant, Coupon $coupon): JsonResponse
    {
        $this->authorize('update', $restaurant);

        if ($coupon->restaurant_id !== $restaurant->id) {
            return ApiResponse::notFound('Coupon not found for this restaurant.');
        }

        $data = $request->validate([
            'name'          => ['sometimes', 'string'],
            'discount_value'=> ['sometimes', 'numeric'],
            'is_active'     => ['nullable', 'boolean'],
            'expires_at'    => ['nullable', 'date'],
        ]);

        return ApiResponse::success($this->promotionService->updateCoupon($coupon, $data), 'Coupon updated.');
    }

    public function destroyCoupon(Request $request, Restaurant $restaurant, Coupon $coupon): JsonResponse
    {
        $this->authorize('update', $restaurant);

        if ($coupon->restaurant_id !== $restaurant->id) {
            return ApiResponse::notFound('Coupon not found for this restaurant.');
        }

        $coupon->delete();
        return ApiResponse::noContent('Coupon deleted.');
    }

    public function validateCoupon(Request $request): JsonResponse
    {
        $data = $request->validate([
            'code'          => ['required', 'string'],
            'order_total'   => ['required', 'numeric', 'min:0'],
            'restaurant_id' => ['nullable', 'integer'],
        ]);

        $result = $this->promotionService->applyCoupon(
            $data['code'],
            $request->user(),
            $data['order_total'],
            $data['restaurant_id'] ?? null
        );

        $discount   = $result['discount_amount'];
        $finalTotal = $result['final_total'];

        return ApiResponse::success([
            'coupon'          => $result['coupon']->only(['code','name','discount_type','discount_value']),
            'discount_amount' => ($discount == (int) $discount) ? (int) $discount : round($discount, 2),
            'final_total'     => ($finalTotal == (int) $finalTotal) ? (int) $finalTotal : round($finalTotal, 2),
        ], 'Coupon is valid.');
    }

    // ── Happy Hours ──────────────────────────────

    public function indexHappyHours(Restaurant $restaurant): JsonResponse
    {
        return ApiResponse::success($this->promotionService->listHappyHours($restaurant->id), 'Happy hours retrieved.');
    }

    public function storeHappyHour(Request $request, Restaurant $restaurant): JsonResponse
    {
        $this->authorize('update', $restaurant);

        $data = $request->validate([
            'name'           => ['required', 'string'],
            'discount_type'  => ['required', 'in:fixed,percentage'],
            'discount_value' => ['required', 'numeric'],
            'days_of_week'   => ['required', 'array'],
            'days_of_week.*' => ['in:monday,tuesday,wednesday,thursday,friday,saturday,sunday'],
            'start_time'     => ['required', 'date_format:H:i'],
            'end_time'       => ['required', 'date_format:H:i', 'after:start_time'],
            'is_active'      => ['nullable', 'boolean'],
            'starts_at'      => ['nullable', 'date'],
            'expires_at'     => ['nullable', 'date'],
        ]);

        $data['restaurant_id'] = $restaurant->id;
        $happyHour = HappyHour::create($data);

        return ApiResponse::created($happyHour, 'Happy hour created.');
    }

    public function activeHappyHour(Restaurant $restaurant): JsonResponse
    {
        $active = $this->promotionService->getActiveHappyHour($restaurant->id);
        return ApiResponse::success($active, $active ? 'Happy hour is active!' : 'No happy hour active right now.');
    }
}
