<?php

namespace App\Http\Requests\Reservation;

use Illuminate\Foundation\Http\FormRequest;

class UpdateReservationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $reservation = $this->route('reservation');
        return $this->user()->can('update', $reservation);
    }

    public function rules(): array
    {
        return [
            'table_id'         => ['sometimes', 'integer', 'exists:tables,id'],
            'reservation_date' => ['sometimes', 'date', 'after_or_equal:today'],
            'start_time'       => ['sometimes', 'date_format:H:i'],
            'end_time'         => ['sometimes', 'date_format:H:i', 'after:start_time'],
            'guest_count'      => ['sometimes', 'integer', 'min:1', 'max:100'],
            'special_requests' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
