<?php

namespace App\Http\Requests\User;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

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
            'email'           => 'required|email|unique:users,email',
            'password'        => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            'operator_number' => 'nullable|string|max:20|unique:users,operator_number',
            'role'            => 'required|in:admin,operator',
            'date_joined'     => 'nullable|date',
            'is_active'       => 'sometimes|boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'            => 'Full name is required.',
            'email.required'           => 'Email is required.',
            'email.unique'             => 'Email already exists.',
            'password.required'        => 'Password is required.',
            'password.confirmed'       => 'Password confirmation does not match.',
            'password.min'             => 'Password must be at least 8 characters with letters and numbers.',
            'operator_number.unique'   => 'Operator number already exists.',
            'role.required'            => 'Role is required.',
            'role.in'                  => 'Role must be admin or operator.',
        ];
    }
}
