<?php

namespace App\Http\Requests\User;

use Illuminate\Foundation\Http\FormRequest;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Role check handled by middleware
    }

    public function rules(): array
    {
        return [
            'name'            => 'required|string|max:255',
            'operator_number' => 'required|string|max:20|unique:users,operator_number',
            'password'        => 'required|string|min:6',
            'role'            => 'required|in:admin,operator',
            'position'        => 'required|string|max:100',
            'department'      => 'nullable|string|max:100',
            'date_joined'     => 'nullable|date',
            'is_active'       => 'sometimes|boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'            => 'Full name is required.',
            'operator_number.required' => 'Operator number is required.',
            'operator_number.unique'   => 'Operator number already exists.',
            'password.required'        => 'Password is required.',
            'password.min'             => 'Password must be at least 6 characters.',
            'role.required'            => 'Role is required.',
            'role.in'                  => 'Role must be admin or operator.',
            'position.required'        => 'Position is required.',
        ];
    }
}
