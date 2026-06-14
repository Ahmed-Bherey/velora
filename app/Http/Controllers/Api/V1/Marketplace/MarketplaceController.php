<?php

namespace App\Http\Controllers\Api\V1\Marketplace;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use App\Services\MarketplaceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MarketplaceController extends Controller
{
    public function __construct(private readonly MarketplaceService $marketplaceService) {}

    public function featured(Request $request): JsonResponse
    {
        return ApiResponse::success(
            $this->marketplaceService->featured($request->integer('per_page', 10)),
            'Featured restaurants retrieved.'
        );
    }

    public function sponsored(Request $request): JsonResponse
    {
        return ApiResponse::success(
            $this->marketplaceService->sponsored($request->integer('per_page', 5)),
            'Sponsored restaurants retrieved.'
        );
    }

    public function nearby(Request $request): JsonResponse
    {
        $request->validate([
            'lat'    => ['required', 'numeric', 'between:-90,90'],
            'lng'    => ['required', 'numeric', 'between:-180,180'],
            'radius' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        return ApiResponse::success(
            $this->marketplaceService->nearby(
                $request->float('lat'),
                $request->float('lng'),
                $request->integer('radius', 5),
                $request->integer('per_page', 15)
            ),
            'Nearby restaurants retrieved.'
        );
    }

    public function addFeaturedListing(Request $request, Restaurant $restaurant): JsonResponse
    {
        $this->authorize('update', $restaurant);

        $data = $request->validate([
            'type'         => ['required', 'in:featured,sponsored,offer'],
            'priority'     => ['nullable', 'integer', 'min:0'],
            'daily_budget' => ['nullable', 'numeric'],
            'starts_at'    => ['required', 'date'],
            'ends_at'      => ['required', 'date', 'after:starts_at'],
        ]);

        $listing = $this->marketplaceService->addFeaturedListing($restaurant, $data);
        return ApiResponse::created($listing, 'Listing added successfully.');
    }
}
