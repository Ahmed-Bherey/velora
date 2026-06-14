<?php

namespace App\Http\Resources\Restaurant;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RestaurantResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'             => $this->id,
            'name'           => $this->name,
            'slug'           => $this->slug,
            'description'    => $this->description,
            'logo'           => $this->logo ? asset('storage/' . $this->logo) : null,
            'cover_image'    => $this->cover_image ? asset('storage/' . $this->cover_image) : null,
            'phone'          => $this->phone,
            'email'          => $this->email,
            'status'         => $this->status->value,
            'working_hours'  => $this->working_hours,
            'average_rating' => $this->average_rating,
            'reviews_count'  => $this->when(isset($this->reviews_count), $this->reviews_count),
            'branches_count' => $this->when(isset($this->branches_count), $this->branches_count),
            'owner'          => $this->whenLoaded('owner', fn () => [
                'id'   => $this->owner->id,
                'name' => $this->owner->name,
            ]),
            'branches'       => BranchResource::collection($this->whenLoaded('branches')),
            'created_at'     => $this->created_at->toIso8601String(),
            'updated_at'     => $this->updated_at->toIso8601String(),
        ];
    }
}
