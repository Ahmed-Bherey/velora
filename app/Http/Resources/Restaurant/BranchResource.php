<?php

namespace App\Http\Resources\Restaurant;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BranchResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'            => $this->id,
            'restaurant_id' => $this->restaurant_id,
            'name'          => $this->name,
            'address'       => $this->address,
            'phone'         => $this->phone,
            'latitude'      => $this->latitude,
            'longitude'     => $this->longitude,
            'working_hours' => $this->working_hours,
            'is_active'     => $this->is_active,
            'halls_count'   => $this->when(isset($this->halls_count), $this->halls_count),
            'created_at'    => $this->created_at->toIso8601String(),
        ];
    }
}
