<?php

namespace App\Http\Requests\Table;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTablePositionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'x_position' => ['required', 'numeric'],
            'y_position' => ['required', 'numeric'],
            'rotation'   => ['nullable', 'numeric', 'between:0,360'],
        ];
    }
}
