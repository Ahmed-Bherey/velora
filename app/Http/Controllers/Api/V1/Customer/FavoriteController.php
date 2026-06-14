<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Resources\Restaurant\RestaurantResource;
use App\Models\FavoriteRestaurant;
use App\Models\Restaurant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FavoriteController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $favorites = $request->user()
            ->favoriteRestaurants()
            ->with(['restaurant' => fn ($q) => $q->withCount('reviews')])
            ->latest()
            ->paginate($request->integer('per_page', 15));

        $restaurants = $favorites->through(fn ($f) => $f->restaurant);

        return ApiResponse::success(
            RestaurantResource::collection($restaurants),
            'Favorites retrieved.'
        );
    }

    public function store(Request $request, Restaurant $restaurant): JsonResponse
    {
        $exists = FavoriteRestaurant::where('customer_id', $request->user()->id)
            ->where('restaurant_id', $restaurant->id)
            ->exists();

        if ($exists) {
            return ApiResponse::error('Restaurant is already in your favorites.', null, 409);
        }

        FavoriteRestaurant::create([
            'customer_id'   => $request->user()->id,
            'restaurant_id' => $restaurant->id,
        ]);

        return ApiResponse::created(null, 'Restaurant added to favorites.');
    }

    public function destroy(Request $request, Restaurant $restaurant): JsonResponse
    {
        $deleted = FavoriteRestaurant::where('customer_id', $request->user()->id)
            ->where('restaurant_id', $restaurant->id)
            ->delete();

        if (!$deleted) {
            return ApiResponse::notFound('Favorite not found.');
        }

        return ApiResponse::noContent('Removed from favorites.');
    }
}
