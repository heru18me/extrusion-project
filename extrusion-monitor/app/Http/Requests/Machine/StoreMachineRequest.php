<?php

namespace App\Http\Requests\Machine;

use Illuminate\Foundation\Http\FormRequest;

class StoreMachineRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Role check handled by middleware
    }

    public function rules(): array
    {
        return [
            'machine_number'  => 'required|string|max:10|unique:machines,machine_number',
            'max_rpm'         => 'required|numeric|min:0',
            'max_line_speed'  => 'required|numeric|min:0',
            'max_blower_hz'   => 'required|numeric|min:0',
            'die_head_size'   => 'required|numeric|min:0',
            'input_mode'      => 'sometimes|in:manual,iot',
            'is_active'       => 'sometimes|boolean',
            // Sprint 18: target production metrics
            'target_output_per_shift' => 'nullable|numeric|min:0',
            'target_yield'            => 'nullable|numeric|min:0',
        ];
    }

    public function messages(): array
    {
        return [
            'machine_number.required' => 'Machine number is required.',
            'machine_number.unique'   => 'Machine number already exists.',
            'max_rpm.required'        => 'Max RPM is required.',
            'max_line_speed.required' => 'Max line speed is required.',
            'max_blower_hz.required'  => 'Max blower (Hz) is required.',
            'die_head_size.required'  => 'Die head size is required.',
            'input_mode.in'           => 'Input mode must be manual or iot.',
        ];
    }
}
