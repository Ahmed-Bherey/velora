<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Restaurant\StoreRestaurantRequest;
use App\Http\Requests\Restaurant\UpdateRestaurantRequest;
use App\Http\Resources\Restaurant\RestaurantResource;
use App\Models\Restaurant;
use App\Services\RestaurantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RestaurantController extends Controller
{
    public function __construct(private readonly RestaurantService $restaurantService) {}

    /**
     * @OA\Get(
     *     path="/api/v1/restaurants",
     *     tags={"Restaurants"},
     *     summary="List restaurants with filtering and pagination",
     *     @OA\Parameter(name="search", in="query", @OA\Schema(type="string")),
     *     @OA\Parameter(name="city", in="query", @OA\Schema(type="string")),
     *     @OA\Parameter(name="rating_min", in="query", @OA\Schema(type="number")),
     *     @OA\Parameter(name="capacity", in="query", @OA\Schema(type="integer")),
     *     @OA\Parameter(name="date", in="query", @OA\Schema(type="string", format="date")),
     *     @OA\Parameter(name="time", in="query", @OA\Schema(type="string")),
     *     @OA\Parameter(name="per_page", in="query", @OA\Schema(type="integer")),
     *     @OA\Parameter(name="sort_by", in="query", @OA\Schema(type="string")),
     *     @OA\Parameter(name="sort_dir", in="query", @OA\Schema(type="string", enum={"asc","desc"})),
     *     @OA\Response(response=200, description="Paginated list of restaurants")
     * )
     */
    public function index(Request $request): JsonResponse
    {
        $restaurants = $this->restaurantService->list(
            $request->only(['search', 'city', 'rating_min', 'capacity', 'date', 'time', 'sort_by', 'sort_dir', 'status']),
            $request->integer('per_page', 15)
        );

        return ApiResponse::success(
            RestaurantResource::collection($restaurants),
            'Restaurants retrieved.'
        );
    }

    /**
     * @OA\Get(
     *     path="/api/v1/restaurants/{slug}",
     *     tags={"Restaurants"},
     *     summary="Get restaurant details by slug",
     *     @OA\Parameter(name="slug", in="path", required=true, @OA\Schema(type="string")),
     *     @OA\Response(response=200, description="Restaurant details")
     * )
     */
    public function show(string $slug): JsonResponse
    {
        $restaurant = $this->restaurantService->findBySlug($slug);

        if (!$restaurant) {
            return ApiResponse::notFound('Restaurant not found.');
        }

        return ApiResponse::success(new RestaurantResource($restaurant), 'Restaurant retrieved.');
    }

    /**
     * @OA\Post(
     *     path="/api/v1/restaurants",
     *     tags={"Restaurants"},
     *     summary="Create a restaurant",
     *     security={{"sanctum":{}}},
     *     @OA\Response(response=201, description="Restaurant created")
     * )
     */
    public function store(StoreRestaurantRequest $request): JsonResponse
    {
        $restaurant = $this->restaurantService->create($request->user(), $request->validated());

        return ApiResponse::created(new RestaurantResource($restaurant), 'Restaurant created successfully.');
    }

    /**
     * @OA\Put(
     *     path="/api/v1/restaurants/{id}",
     *     tags={"Restaurants"},
     *     summary="Update a restaurant",
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Restaurant updated")
     * )
     */
    public function update(UpdateRestaurantRequest $request, Restaurant $restaurant): JsonResponse
    {
        $updated = $this->restaurantService->update($restaurant, $request->validated());

        return ApiResponse::success(new RestaurantResource($updated), 'Restaurant updated successfully.');
    }

    /**
     * @OA\Delete(
     *     path="/api/v1/restaurants/{id}",
     *     tags={"Restaurants"},
     *     summary="Delete a restaurant",
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Restaurant deleted")
     * )
     */
    public function destroy(Request $request, Restaurant $restaurant): JsonResponse
    {
        $this->authorize('delete', $restaurant);

        $this->restaurantService->delete($restaurant);

        return ApiResponse::noContent('Restaurant deleted successfully.');
    }

    public function search(Request $request): JsonResponse
    {
        $request->validate(['q' => ['required', 'string', 'min:2']]);

        $restaurants = $this->restaurantService->search(
            $request->q,
            $request->only(['city', 'rating_min', 'capacity', 'date', 'time']),
            $request->integer('per_page', 15)
        );

        return ApiResponse::success(RestaurantResource::collection($restaurants), 'Search results.');
    }
}
