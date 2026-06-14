<?php

namespace App\Http\Resources\Hall;

use App\Http\Resources\Table\TableResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class HallResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'           => $this->id,
            'branch_id'    => $this->branch_id,
            'name'         => $this->name,
            'description'  => $this->description,
            'is_active'    => $this->is_active,
            'tables_count' => $this->when(isset($this->tables_count), $this->tables_count),
            'tables'       => TableResource::collection($this->whenLoaded('tables')),
            'created_at'   => $this->created_at->toIso8601String(),
        ];
    }
}
