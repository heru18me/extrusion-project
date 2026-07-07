<?php

namespace App\Http\Requests\Iot;

use Illuminate\Foundation\Http\FormRequest;

class StoreIotReadingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Auth handled by CheckDeviceToken middleware
    }

    public function rules(): array
    {
        return [
            'rpm'                => 'nullable|numeric|min:0',
            'line_speed'         => 'nullable|numeric|min:0',
            'blower_hz'          => 'nullable|numeric|min:0',
            'heater_data'        => 'nullable|array',
            'heater_data.*.zone' => 'required|string',
            'heater_data.*.temp' => 'required|numeric',
            'recorded_at'        => 'required|date',
        ];
    }
}
