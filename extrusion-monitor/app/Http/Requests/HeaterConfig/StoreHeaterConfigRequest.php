<?php

namespace App\Http\Requests\HeaterConfig;

use App\Models\HeaterConfig;
use Illuminate\Foundation\Http\FormRequest;

class StoreHeaterConfigRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Role check handled by middleware
    }

    public function rules(): array
    {
        return [
            'machine_id'     => 'required|exists:machines,id',
            'zone_name'      => ['required', 'string', 'in:' . implode(',', HeaterConfig::VALID_ZONES)],
            'order_position' => 'required|integer|min:1',
            'is_active'      => 'sometimes|boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'machine_id.required'     => 'Machine is required.',
            'machine_id.exists'       => 'Machine not found.',
            'zone_name.required'      => 'Zone name is required.',
            'zone_name.in'            => 'Invalid zone. Valid zones: C1, C2, C3, C4, C5, AD, J, D1, D2, D3, D4, D5.',
            'order_position.required' => 'Display order is required.',
            'order_position.integer'  => 'Display order must be a number.',
        ];
    }
}
