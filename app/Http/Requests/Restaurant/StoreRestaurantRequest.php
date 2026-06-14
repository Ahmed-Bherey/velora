<?php

namespace App\Http\Requests\Restaurant;

use App\Enums\RestaurantStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRestaurantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', \App\Models\Restaurant::class);
    }

    public function rules(): array
    {
        return [
            'name'          => ['required', 'string', 'max:255'],
            'description'   => ['nullable', 'string', 'max:5000'],
            'logo'          => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'cover_image'   => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'phone'         => ['nullable', 'string', 'max:20'],
            'email'         => ['nullable', 'email', 'max:255'],
            'status'        => ['nullable', Rule::enum(RestaurantStatus::class)],
            'working_hours' => ['nullable', 'array'],
            'working_hours.*.open'   => ['nullable', 'date_format:H:i'],
            'working_hours.*.close'  => ['nullable', 'date_format:H:i'],
            'working_hours.*.closed' => ['nullable', 'boolean'],
        ];
    }
}
