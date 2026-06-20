<?php

namespace App\Http\Requests\Product;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Role check handled by middleware
    }

    public function rules(): array
    {
        return [
            'item_name' => 'sometimes|string|max:255',
            'layer'     => 'sometimes|integer|min:1',
            'density'   => 'sometimes|numeric|min:0',
            'thickness' => 'sometimes|numeric|min:0',
            'width'     => 'sometimes|numeric|min:0',
        ];
    }

    public function messages(): array
    {
        return [
            'layer.integer' => 'Layers must be a whole number.',
        ];
    }
}
