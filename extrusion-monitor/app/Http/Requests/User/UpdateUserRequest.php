<?php

namespace App\Http\Requests\User;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Role check handled by middleware
    }

    public function rules(): array
    {
        $userId = $this->route('id');

        return [
            'name'            => 'sometimes|string|max:255',
            'operator_number' => ['sometimes', 'required', 'string', 'max:20', Rule::unique('users', 'operator_number')->ignore($userId)],
            'role'            => 'sometimes|in:admin,operator',
            'position'        => 'sometimes|required|string|max:100',
            'department'      => 'sometimes|nullable|string|max:100',
            'date_joined'     => 'sometimes|nullable|date',
        ];
    }

    public function messages(): array
    {
        return [
            'operator_number.required' => 'Operator number is required.',
            'operator_number.unique'   => 'Operator number already exists.',
            'role.in'                  => 'Role must be admin or operator.',
        ];
    }
}
