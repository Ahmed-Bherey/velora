<?php

namespace App\Http\Resources\Reservation;

use App\Http\Resources\Table\TableResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReservationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                  => $this->id,
            'confirmation_code'   => $this->confirmation_code,
            'status'              => $this->status->value,
            'status_label'        => $this->status->label(),
            'reservation_date'    => $this->reservation_date->format('Y-m-d'),
            'start_time'          => $this->start_time,
            'end_time'            => $this->end_time,
            'guest_count'         => $this->guest_count,
            'special_requests'    => $this->special_requests,
            'cancelled_at'        => $this->cancelled_at?->toIso8601String(),
            'cancellation_reason' => $this->cancellation_reason,
            'customer'            => $this->whenLoaded('customer', fn () => [
                'id'    => $this->customer->id,
                'name'  => $this->customer->name,
                'email' => $this->customer->email,
                'phone' => $this->customer->phone,
            ]),
            'restaurant'          => $this->whenLoaded('restaurant', fn () => [
                'id'   => $this->restaurant->id,
                'name' => $this->restaurant->name,
                'logo' => $this->restaurant->logo ? asset('storage/' . $this->restaurant->logo) : null,
            ]),
            'branch'              => $this->whenLoaded('branch', fn () => [
                'id'      => $this->branch->id,
                'name'    => $this->branch->name,
                'address' => $this->branch->address,
            ]),
            'hall'                => $this->whenLoaded('hall', fn () => [
                'id'   => $this->hall->id,
                'name' => $this->hall->name,
            ]),
            'table'               => $this->whenLoaded('table', fn () => [
                'id'       => $this->table->id,
                'name'     => $this->table->name,
                'capacity' => $this->table->capacity,
                'is_vip'   => $this->table->is_vip,
            ]),
            'guests'              => $this->whenLoaded('guests', fn () =>
                $this->guests->map(fn ($g) => [
                    'id'    => $g->id,
                    'name'  => $g->name,
                    'phone' => $g->phone,
                    'email' => $g->email,
                ])
            ),
            'created_at'          => $this->created_at->toIso8601String(),
            'updated_at'          => $this->updated_at->toIso8601String(),
        ];
    }
}
