<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Review\StoreReviewRequest;
use App\Http\Requests\Review\UpdateReviewRequest;
use App\Http\Resources\Review\ReviewResource;
use App\Models\Restaurant;
use App\Models\Review;
use App\Services\ReviewService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function __construct(private readonly ReviewService $reviewService) {}

    public function index(Restaurant $restaurant, Request $request): JsonResponse
    {
        $reviews = $this->reviewService->list($restaurant, $request->integer('per_page', 15));

        return ApiResponse::success(ReviewResource::collection($reviews), 'Reviews retrieved.');
    }

    public function store(StoreReviewRequest $request, Restaurant $restaurant): JsonResponse
    {
        $review = $this->reviewService->create($request->user(), $restaurant, $request->validated());

        return ApiResponse::created(new ReviewResource($review), 'Review submitted successfully.');
    }

    public function update(UpdateReviewRequest $request, Review $review): JsonResponse
    {
        $updated = $this->reviewService->update($review, $request->validated());

        return ApiResponse::success(new ReviewResource($updated), 'Review updated.');
    }

    public function destroy(Request $request, Review $review): JsonResponse
    {
        $this->authorize('delete', $review);

        $this->reviewService->delete($review);

        return ApiResponse::noContent('Review deleted.');
    }
}
