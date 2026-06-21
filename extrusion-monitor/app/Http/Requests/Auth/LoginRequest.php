<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    /**
     * Semua user boleh mencoba login.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Validation rules per API_CONTRACT.md.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'operator_number' => ['required', 'string'],
            'password'        => ['required', 'string', 'min:6'],
        ];
    }

    /**
     * Validation messages per UI_TEXT.md (English).
     */
    public function messages(): array
    {
        return [
            'operator_number.required' => 'Operator number is required.',
            'password.required'        => 'Password is required.',
            'password.min'             => 'Password must be at least 6 characters.',
        ];
    }
}
