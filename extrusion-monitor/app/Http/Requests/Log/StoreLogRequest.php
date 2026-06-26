<?php

namespace App\Http\Requests\Log;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Cache;

class StoreLogRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Role check handled by middleware
    }

    public function rules(): array
    {
        return [
            'machine_id'       => 'required|exists:machines,id',
            'operator_id'      => 'required|exists:users,id',
            'customer_id'      => 'nullable|exists:customers,id',
            'product_id'       => 'nullable|exists:products,id',
            'shift'            => 'required|in:1,2',
            'machine_status'   => 'required|boolean',

            // off_note wajib saat machine_status = false
            'off_note'         => 'required_if:machine_status,false|nullable|string',

            'rpm'              => 'nullable|numeric|min:0',
            'line_speed'       => 'nullable|numeric|min:0',
            'blower_hz'        => 'nullable|numeric|min:0',
            'stabilizer_size'  => 'nullable|numeric|min:0',
            'output_kg_hr'     => 'nullable|numeric|min:0',
            'yield_value'      => 'nullable|numeric|min:0',
            'bur_value'        => 'nullable|numeric|min:0',

            'heater_values'                        => 'nullable|array',
            'heater_values.*.heater_config_id'     => 'required|exists:heater_configs,id',
            'heater_values.*.temperature_celsius'  => 'required|numeric',

            'logged_at' => 'required|date',
        ];
    }

    public function messages(): array
    {
        return [
            'machine_id.required'      => 'Machine is required.',
            'machine_id.exists'        => 'Machine not found.',
            'operator_id.required'     => 'Operator is required.',
            'operator_id.exists'       => 'Operator not found.',
            'shift.required'           => 'Shift is required.',
            'shift.in'                 => 'Shift must be 1 (morning) or 2 (night).',
            'machine_status.required'  => 'Machine status is required.',
            'off_note.required_if'     => 'Downtime reason is required when machine is stopped.',
            'logged_at.required'       => 'Log timestamp is required.',
            'heater_values.*.heater_config_id.exists' => 'Heater zone not found.',
        ];
    }

    /**
     * Check for duplicate submission:
     * same machine_id + operator_id submitted within 10 seconds.
     *
     * Returns true if this is a duplicate (should return 429).
     */
    public function isDuplicate(): bool
    {
        $key = sprintf(
            'log_submit_%d_%d',
            $this->integer('machine_id'),
            $this->integer('operator_id')
        );

        if (Cache::has($key)) {
            return true;
        }

        // Lock for 10 seconds
        Cache::put($key, true, 10);

        return false;
    }
}
