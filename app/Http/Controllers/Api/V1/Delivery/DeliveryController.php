<?php

namespace App\Http\Controllers\Api\V1\Delivery;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\DeliveryAddress;
use App\Models\DeliveryZone;
use App\Models\RestaurantBranch;
use App\Services\DeliveryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DeliveryController extends Controller
{
    public function __construct(private readonly DeliveryService $deliveryService) {}

    // ── Addresses ────────────────────────────────

    public function addresses(Request $request): JsonResponse
    {
        return ApiResponse::success(
            $this->deliveryService->getAddresses($request->user()),
            'Delivery addresses retrieved.'
        );
    }

    public function addAddress(Request $request): JsonResponse
    {
        $data = $request->validate([
            'label'          => ['nullable', 'string', 'max:50'],
            'address_line_1' => ['required', 'string', 'max:255'],
            'address_line_2' => ['nullable', 'string'],
            'city'           => ['required', 'string'],
            'area'           => ['nullable', 'string'],
            'latitude'       => ['nullable', 'numeric', 'between:-90,90'],
            'longitude'      => ['nullable', 'numeric', 'between:-180,180'],
            'is_default'     => ['nullable', 'boolean'],
        ]);

        $address = $this->deliveryService->addAddress($request->user(), $data);
        return ApiResponse::created($address, 'Address added.');
    }

    public function updateAddress(Request $request, DeliveryAddress $address): JsonResponse
    {
        if ($address->customer_id !== $request->user()->id) {
            return ApiResponse::forbidden();
        }

        $data = $request->validate([
            'label'          => ['nullable', 'string'],
            'address_line_1' => ['sometimes', 'string'],
            'city'           => ['sometimes', 'string'],
            'latitude'       => ['nullable', 'numeric'],
            'longitude'      => ['nullable', 'numeric'],
            'is_default'     => ['nullable', 'boolean'],
        ]);

        return ApiResponse::success($this->deliveryService->updateAddress($address, $data), 'Address updated.');
    }

    public function deleteAddress(Request $request, DeliveryAddress $address): JsonResponse
    {
        if ($address->customer_id !== $request->user()->id) {
            return ApiResponse::forbidden();
        }
        $this->deliveryService->deleteAddress($address);
        return ApiResponse::noContent('Address deleted.');
    }

    // ── Zones ────────────────────────────────────

    public function zones(RestaurantBranch $branch): JsonResponse
    {
        return ApiResponse::success(
            $this->deliveryService->getZones($branch),
            'Delivery zones retrieved.'
        );
    }

    public function storeZone(Request $request, RestaurantBranch $branch): JsonResponse
    {
        $this->authorize('update', $branch->restaurant);

        $data = $request->validate([
            'name'               => ['required', 'string'],
            'radius_km'          => ['required', 'numeric', 'min:0.5'],
            'delivery_fee'       => ['required', 'numeric', 'min:0'],
            'minimum_order'      => ['nullable', 'numeric'],
            'estimated_minutes'  => ['nullable', 'integer', 'min:5'],
            'is_active'          => ['nullable', 'boolean'],
        ]);

        $data['branch_id'] = $branch->id;
        $zone = DeliveryZone::create($data);
        return ApiResponse::created($zone, 'Delivery zone created.');
    }

    public function updateZone(Request $request, RestaurantBranch $branch, DeliveryZone $zone): JsonResponse
    {
        $this->authorize('update', $branch->restaurant);

        if ($zone->branch_id !== $branch->id) {
            return ApiResponse::notFound('Zone not found for this branch.');
        }

        $data = $request->validate([
            'name'              => ['sometimes', 'string'],
            'radius_km'         => ['sometimes', 'numeric'],
            'delivery_fee'      => ['sometimes', 'numeric'],
            'minimum_order'     => ['nullable', 'numeric'],
            'estimated_minutes' => ['nullable', 'integer'],
            'is_active'         => ['nullable', 'boolean'],
        ]);

        $zone->update($data);
        return ApiResponse::success($zone->fresh(), 'Zone updated.');
    }

    public function calculateFee(Request $request, RestaurantBranch $branch): JsonResponse
    {
        $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $result = $this->deliveryService->calculateFee($branch, $request->float('lat'), $request->float('lng'));
        return ApiResponse::success($result, 'Delivery fee calculated.');
    }
}
