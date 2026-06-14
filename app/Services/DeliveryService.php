<?php

namespace App\Services;

use App\Models\DeliveryAddress;
use App\Models\DeliveryZone;
use App\Models\RestaurantBranch;
use App\Models\User;

class DeliveryService
{
    public function getAddresses(User $customer)
    {
        return DeliveryAddress::where('customer_id', $customer->id)
            ->orderByDesc('is_default')
            ->get();
    }

    public function addAddress(User $customer, array $data): DeliveryAddress
    {
        if ($data['is_default'] ?? false) {
            DeliveryAddress::where('customer_id', $customer->id)->update(['is_default' => false]);
        }

        return DeliveryAddress::create(array_merge($data, ['customer_id' => $customer->id]));
    }

    public function updateAddress(DeliveryAddress $address, array $data): DeliveryAddress
    {
        if ($data['is_default'] ?? false) {
            DeliveryAddress::where('customer_id', $address->customer_id)
                ->where('id', '!=', $address->id)
                ->update(['is_default' => false]);
        }

        $address->update($data);
        return $address->fresh();
    }

    public function deleteAddress(DeliveryAddress $address): bool
    {
        return $address->delete();
    }

    public function getZones(RestaurantBranch $branch)
    {
        return DeliveryZone::where('branch_id', $branch->id)
            ->where('is_active', true)
            ->orderBy('radius_km')
            ->get();
    }

    public function calculateFee(RestaurantBranch $branch, float $customerLat, float $customerLng): array
    {
        if (!$branch->latitude || !$branch->longitude) {
            return ['error' => 'Branch location not configured.'];
        }

        $distance = $this->haversine($branch->latitude, $branch->longitude, $customerLat, $customerLng);
        $zones    = DeliveryZone::where('branch_id', $branch->id)
            ->where('is_active', true)
            ->orderBy('radius_km')
            ->get();

        foreach ($zones as $zone) {
            if ($distance <= $zone->radius_km) {
                return [
                    'zone'              => $zone->name,
                    'distance_km'       => round($distance, 2),
                    'delivery_fee'      => (($fee = (float) $zone->delivery_fee) == (int) $fee) ? (int) $fee : round($fee, 2),
                    'minimum_order'     => $zone->minimum_order,
                    'estimated_minutes' => $zone->estimated_minutes,
                ];
            }
        }

        return ['error' => 'Address is outside our delivery zones.'];
    }

    private function haversine(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earth = 6371;
        $dLat  = deg2rad($lat2 - $lat1);
        $dLng  = deg2rad($lng2 - $lng1);
        $a     = sin($dLat / 2) ** 2
               + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
        return $earth * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}
