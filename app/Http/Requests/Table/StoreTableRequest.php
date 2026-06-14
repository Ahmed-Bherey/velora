<?php

namespace App\Http\Requests\Table;

use App\Enums\TableShape;
use App\Enums\TableStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTableRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'       => ['required', 'string', 'max:100'],
            'capacity'   => ['required', 'integer', 'min:1', 'max:100'],
            'shape'      => ['required', Rule::enum(TableShape::class)],
            'x_position' => ['nullable', 'numeric'],
            'y_position' => ['nullable', 'numeric'],
            'width'      => ['nullable', 'numeric', 'min:10'],
            'height'     => ['nullable', 'numeric', 'min:10'],
            'rotation'   => ['nullable', 'numeric', 'between:0,360'],
            'is_vip'     => ['nullable', 'boolean'],
            'status'     => ['nullable', Rule::enum(TableStatus::class)],
        ];
    }
}
