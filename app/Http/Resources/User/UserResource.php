<?php

namespace App\Http\Resources\User;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                 => $this->id,
            'name'               => $this->name,
            'email'              => $this->email,
            'phone'              => $this->phone,
            'email_verified_at'  => $this->email_verified_at?->toIso8601String(),
            'roles'              => $this->whenLoaded('roles', fn () => $this->roles->pluck('name')),
            'created_at'         => $this->created_at->toIso8601String(),
        ];
    }
}
