<?php

namespace App\Http\Resources\Table;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TableResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'         => $this->id,
            'hall_id'    => $this->hall_id,
            'name'       => $this->name,
            'capacity'   => $this->capacity,
            'shape'      => $this->shape->value,
            'x_position' => $this->x_position,
            'y_position' => $this->y_position,
            'width'      => $this->width,
            'height'     => $this->height,
            'rotation'   => $this->rotation,
            'is_vip'     => $this->is_vip,
            'status'     => $this->status->value,
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
