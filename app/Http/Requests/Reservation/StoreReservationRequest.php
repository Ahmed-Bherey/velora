<?php

namespace App\Http\Requests\Reservation;

use Illuminate\Foundation\Http\FormRequest;

class StoreReservationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', \App\Models\Reservation::class);
    }

    public function rules(): array
    {
        return [
            'restaurant_id'    => ['required', 'integer', 'exists:restaurants,id'],
            'branch_id'        => ['required', 'integer', 'exists:restaurant_branches,id'],
            'hall_id'          => ['required', 'integer', 'exists:halls,id'],
            'table_id'         => ['required', 'integer', 'exists:tables,id'],
            'reservation_date' => ['required', 'date', 'after_or_equal:today'],
            'start_time'       => ['required', 'date_format:H:i'],
            'end_time'         => ['required', 'date_format:H:i', 'after:start_time'],
            'guest_count'      => ['required', 'integer', 'min:1', 'max:100'],
            'special_requests' => ['nullable', 'string', 'max:1000'],
            'guests'           => ['nullable', 'array', 'max:20'],
            'guests.*.name'    => ['required_with:guests', 'string', 'max:255'],
            'guests.*.phone'   => ['nullable', 'string', 'max:20'],
            'guests.*.email'   => ['nullable', 'email', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'reservation_date.after_or_equal' => 'You cannot make a reservation for a past date.',
            'end_time.after'                  => 'End time must be after start time.',
        ];
    }
}
