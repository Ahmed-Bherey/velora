<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Services\DashboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(private readonly DashboardService $dashboardService) {}

    /**
     * @OA\Get(
     *     path="/api/v1/admin/dashboard",
     *     tags={"Admin"},
     *     summary="Get platform overview statistics",
     *     security={{"sanctum":{}}},
     *     @OA\Response(response=200, description="Overview stats")
     * )
     */
    public function overview(): JsonResponse
    {
        return ApiResponse::success(
            $this->dashboardService->getOverviewStats(),
            'Dashboard statistics retrieved.'
        );
    }

    public function reservationStats(Request $request): JsonResponse
    {
        $stats = $this->dashboardService->getReservationStats(
            $request->only(['from_date', 'to_date'])
        );

        return ApiResponse::success($stats, 'Reservation statistics retrieved.');
    }

    public function restaurantStats(): JsonResponse
    {
        return ApiResponse::success(
            $this->dashboardService->getRestaurantStats(),
            'Restaurant statistics retrieved.'
        );
    }

    public function revenueStats(Request $request): JsonResponse
    {
        $stats = $this->dashboardService->getRevenueStats(
            $request->only(['from_date', 'to_date'])
        );

        return ApiResponse::success($stats, 'Revenue statistics retrieved.');
    }
}
