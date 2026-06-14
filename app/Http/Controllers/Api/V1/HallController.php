<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Hall\StoreHallRequest;
use App\Http\Resources\Hall\HallResource;
use App\Http\Resources\Table\TableResource;
use App\Models\Hall;
use App\Models\RestaurantBranch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HallController extends Controller
{
    public function index(RestaurantBranch $branch): JsonResponse
    {
        $halls = $branch->halls()->withCount('tables')->get();

        return ApiResponse::success(HallResource::collection($halls), 'Halls retrieved.');
    }

    public function show(RestaurantBranch $branch, Hall $hall): JsonResponse
    {
        if ($hall->branch_id !== $branch->id) {
            return ApiResponse::notFound('Hall not found for this branch.');
        }

        return ApiResponse::success(
            new HallResource($hall->loadCount('tables')),
            'Hall retrieved.'
        );
    }

    public function store(StoreHallRequest $request, RestaurantBranch $branch): JsonResponse
    {
        $this->authorize('update', $branch->restaurant);

        $hall = $branch->halls()->create($request->validated());

        return ApiResponse::created(new HallResource($hall), 'Hall created successfully.');
    }

    public function update(Request $request, RestaurantBranch $branch, Hall $hall): JsonResponse
    {
        $this->authorize('update', $branch->restaurant);

        if ($hall->branch_id !== $branch->id) {
            return ApiResponse::notFound('Hall not found for this branch.');
        }

        $validated = $request->validate([
            'name'        => ['sometimes', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active'   => ['nullable', 'boolean'],
        ]);

        $hall->update($validated);

        return ApiResponse::success(new HallResource($hall->fresh()), 'Hall updated successfully.');
    }

    public function destroy(Request $request, RestaurantBranch $branch, Hall $hall): JsonResponse
    {
        $this->authorize('delete', $branch->restaurant);

        if ($hall->branch_id !== $branch->id) {
            return ApiResponse::notFound('Hall not found for this branch.');
        }

        $hall->delete();

        return ApiResponse::noContent('Hall deleted successfully.');
    }

    /**
     * Get the full visual layout of a hall including all table positions.
     */
    public function layout(Hall $hall): JsonResponse
    {
        $hall->load('tables');

        return ApiResponse::success([
            'hall'   => new HallResource($hall),
            'tables' => TableResource::collection($hall->tables),
        ], 'Hall layout retrieved.');
    }
}
