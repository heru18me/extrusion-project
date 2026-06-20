<?php

namespace App\Http\Requests\Display;

use Illuminate\Foundation\Http\FormRequest;

class UpdateDisplaySettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Role check handled by middleware
    }

    public function rules(): array
    {
        return [
            'columns'          => 'sometimes|integer|min:1|max:4',
            'interval_seconds' => 'sometimes|integer|min:5|max:60',
            'auto_slide'       => 'sometimes|boolean',
            'is_public'        => 'sometimes|boolean',
            'regenerate_token' => 'sometimes|boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'columns.min'           => 'Grid columns must be between 1 and 4.',
            'columns.max'           => 'Grid columns must be between 1 and 4.',
            'interval_seconds.min'  => 'Slide interval must be between 5 and 60 seconds.',
            'interval_seconds.max'  => 'Slide interval must be between 5 and 60 seconds.',
        ];
    }
}
