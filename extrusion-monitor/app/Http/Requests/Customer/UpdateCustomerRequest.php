<?php

namespace App\Http\Requests\Customer;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Role check handled by middleware
    }

    public function rules(): array
    {
        return [
            'name'      => ['required', 'string', 'max:255', Rule::unique('customers', 'name')->ignore($this->customer)],
            'is_active' => 'sometimes|boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Customer name is required.',
            'name.unique'   => 'Customer name already exists.',
        ];
    }
}
