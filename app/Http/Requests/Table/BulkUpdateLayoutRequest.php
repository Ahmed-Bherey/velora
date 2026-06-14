<?php

namespace App\Http\Requests\Table;

use Illuminate\Foundation\Http\FormRequest;

class BulkUpdateLayoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tables'             => ['required', 'array', 'min:1'],
            'tables.*.id'        => ['required', 'integer', 'exists:tables,id'],
            'tables.*.x_position'=> ['required', 'numeric'],
            'tables.*.y_position'=> ['required', 'numeric'],
            'tables.*.width'     => ['nullable', 'numeric', 'min:10'],
            'tables.*.height'    => ['nullable', 'numeric', 'min:10'],
            'tables.*.rotation'  => ['nullable', 'numeric', 'between:0,360'],
        ];
    }
}
