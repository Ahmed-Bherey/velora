<?php

namespace App\Http\Controllers\Api\V1\Loyalty;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Services\LoyaltyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LoyaltyController extends Controller
{
    public function __construct(private readonly LoyaltyService $loyaltyService) {}

    public function account(Request $request): JsonResponse
    {
        $details = $this->loyaltyService->getAccountDetails($request->user());
        return ApiResponse::success($details, 'Loyalty account retrieved.');
    }

    public function redeem(Request $request): JsonResponse
    {
        $data = $request->validate(['points' => ['required', 'integer', 'min:1']]);

        $discount = $this->loyaltyService->redeemPoints($request->user(), $data['points']);

        return ApiResponse::success([
            'points_redeemed'  => $data['points'],
            'discount_amount'  => $discount,
        ], "Redeemed {$data['points']} points for {$discount} EGP discount.");
    }

    public function transactions(Request $request): JsonResponse
    {
        $account      = $this->loyaltyService->getOrCreateAccount($request->user());
        $transactions = $account->transactions()->latest()->paginate($request->integer('per_page', 20));

        return ApiResponse::success($transactions, 'Loyalty transactions retrieved.');
    }
}
