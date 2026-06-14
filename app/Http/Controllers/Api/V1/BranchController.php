<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Branch\StoreBranchRequest;
use App\Http\Requests\Branch\UpdateWorkingHoursRequest;
use App\Http\Resources\Restaurant\BranchResource;
use App\Models\Restaurant;
use App\Models\RestaurantBranch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BranchController extends Controller
{
    public function index(Restaurant $restaurant): JsonResponse
    {
        $branches = $restaurant->branches()
            ->withCount('halls')
            ->get();

        return ApiResponse::success(BranchResource::collection($branches), 'Branches retrieved.');
    }

    public function show(Restaurant $restaurant, RestaurantBranch $branch): JsonResponse
    {
        if ($branch->restaurant_id !== $restaurant->id) {
            return ApiResponse::notFound('Branch not found for this restaurant.');
        }

        return ApiResponse::success(new BranchResource($branch->loadCount('halls')), 'Branch retrieved.');
    }

    public function store(StoreBranchRequest $request, Restaurant $restaurant): JsonResponse
    {
        $this->authorize('update', $restaurant);

        $branch = $restaurant->branches()->create($request->validated());

        return ApiResponse::created(new BranchResource($branch), 'Branch created successfully.');
    }

    public function update(Request $request, Restaurant $restaurant, RestaurantBranch $branch): JsonResponse
    {
        $this->authorize('update', $restaurant);

        if ($branch->restaurant_id !== $restaurant->id) {
            return ApiResponse::notFound('Branch not found for this restaurant.');
        }

        $validated = $request->validate([
            'name'          => ['sometimes', 'string', 'max:255'],
            'address'       => ['sometimes', 'string', 'max:1000'],
            'phone'         => ['nullable', 'string', 'max:20'],
            'latitude'      => ['nullable', 'numeric', 'between:-90,90'],
            'longitude'     => ['nullable', 'numeric', 'between:-180,180'],
            'working_hours' => ['nullable', 'array'],
            'is_active'     => ['nullable', 'boolean'],
        ]);

        $branch->update($validated);

        return ApiResponse::success(new BranchResource($branch->fresh()), 'Branch updated successfully.');
    }

    public function updateWorkingHours(UpdateWorkingHoursRequest $request, Restaurant $restaurant, RestaurantBranch $branch): JsonResponse
    {
        $this->authorize('update', $restaurant);

        if ($branch->restaurant_id !== $restaurant->id) {
            return ApiResponse::notFound('Branch not found for this restaurant.');
        }

        $branch->update(['working_hours' => $request->working_hours]);

        return ApiResponse::success(new BranchResource($branch->fresh()), 'Working hours updated successfully.');
    }

    public function destroy(Request $request, Restaurant $restaurant, RestaurantBranch $branch): JsonResponse
    {
        $this->authorize('delete', $restaurant);

        if ($branch->restaurant_id !== $restaurant->id) {
            return ApiResponse::notFound('Branch not found for this restaurant.');
        }

        $branch->delete();

        return ApiResponse::noContent('Branch deleted successfully.');
    }
}
