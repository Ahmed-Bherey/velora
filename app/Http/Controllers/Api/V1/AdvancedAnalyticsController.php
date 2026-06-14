<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use App\Services\AdvancedAnalyticsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdvancedAnalyticsController extends Controller
{
    public function __construct(private readonly AdvancedAnalyticsService $analyticsService) {}

    private function dates(Request $request): array
    {
        return [
            $request->input('from_date', now()->subDays(30)->format('Y-m-d')),
            $request->input('to_date', now()->format('Y-m-d')),
        ];
    }

    public function fullDashboard(Request $request, Restaurant $restaurant): JsonResponse
    {
        $this->authorize('update', $restaurant);
        [$from, $to] = $this->dates($request);

        return ApiResponse::success(
            $this->analyticsService->fullDashboard($restaurant->id, $from, $to),
            'Analytics dashboard retrieved.'
        );
    }

    public function peakHours(Request $request, Restaurant $restaurant): JsonResponse
    {
        $this->authorize('update', $restaurant);
        [$from, $to] = $this->dates($request);

        return ApiResponse::success(
            $this->analyticsService->peakHours($restaurant->id, $from, $to),
            'Peak hours retrieved.'
        );
    }

    public function revenuePerTable(Request $request, Restaurant $restaurant): JsonResponse
    {
        $this->authorize('update', $restaurant);
        [$from, $to] = $this->dates($request);

        return ApiResponse::success(
            $this->analyticsService->revenuePerTable($restaurant->id, $from, $to),
            'Revenue per table retrieved.'
        );
    }

    public function revenuePerBranch(Request $request, Restaurant $restaurant): JsonResponse
    {
        $this->authorize('update', $restaurant);
        [$from, $to] = $this->dates($request);

        return ApiResponse::success(
            $this->analyticsService->revenuePerBranch($restaurant->id, $from, $to),
            'Revenue per branch retrieved.'
        );
    }

    public function popularItems(Request $request, Restaurant $restaurant): JsonResponse
    {
        $this->authorize('update', $restaurant);

        return ApiResponse::success(
            $this->analyticsService->popularMenuItems($restaurant->id, $request->integer('limit', 10)),
            'Popular items retrieved.'
        );
    }

    public function popularTables(Request $request, Restaurant $restaurant): JsonResponse
    {
        $this->authorize('update', $restaurant);

        return ApiResponse::success(
            $this->analyticsService->popularTables($restaurant->id, $request->integer('limit', 10)),
            'Popular tables retrieved.'
        );
    }

    public function repeatCustomers(Request $request, Restaurant $restaurant): JsonResponse
    {
        $this->authorize('update', $restaurant);

        return ApiResponse::success(
            $this->analyticsService->repeatCustomers($restaurant->id, $request->integer('min_visits', 2)),
            'Repeat customers retrieved.'
        );
    }

    public function retention(Request $request, Restaurant $restaurant): JsonResponse
    {
        $this->authorize('update', $restaurant);
        [$from, $to] = $this->dates($request);

        return ApiResponse::success(
            $this->analyticsService->customerRetentionRate($restaurant->id, $from, $to),
            'Customer retention retrieved.'
        );
    }

    public function avgDuration(Restaurant $restaurant): JsonResponse
    {
        $this->authorize('update', $restaurant);

        return ApiResponse::success(
            $this->analyticsService->averageDiningDuration($restaurant->id),
            'Average dining duration retrieved.'
        );
    }
}
