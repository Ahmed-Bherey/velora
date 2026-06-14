<?php

namespace App\Http\Requests\Branch;

use Illuminate\Foundation\Http\FormRequest;

class UpdateWorkingHoursRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'working_hours'                     => ['required', 'array'],
            'working_hours.*'                   => ['array'],
            'working_hours.*.open'              => ['required_with:working_hours.*', 'date_format:H:i'],
            'working_hours.*.close'             => ['required_with:working_hours.*', 'date_format:H:i', 'after:working_hours.*.open'],
            'working_hours.*.is_closed'         => ['sometimes', 'boolean'],
        ];
    }
}
