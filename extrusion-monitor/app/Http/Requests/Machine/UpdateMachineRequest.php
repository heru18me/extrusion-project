<?php

namespace App\Http\Requests\Machine;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMachineRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Role check handled by middleware
    }

    public function rules(): array
    {
        $machineId = $this->route('id');

        return [
            'machine_number' => [
                'sometimes',
                'string',
                'max:10',
                Rule::unique('machines', 'machine_number')->ignore($machineId),
            ],
            'max_rpm'        => 'sometimes|numeric|min:0',
            'max_line_speed' => 'sometimes|numeric|min:0',
            'max_blower_hz'  => 'sometimes|numeric|min:0',
            'die_head_size'  => 'sometimes|numeric|min:0',
            'input_mode'     => 'sometimes|in:manual,iot',
            // Sprint 18: target production metrics
            'target_output_per_shift' => 'nullable|numeric|min:0',
            'target_yield'            => 'nullable|numeric|min:0',
        ];
    }

    public function messages(): array
    {
        return [
            'machine_number.unique' => 'Machine number already exists.',
            'input_mode.in'         => 'Input mode must be manual or iot.',
        ];
    }
}
