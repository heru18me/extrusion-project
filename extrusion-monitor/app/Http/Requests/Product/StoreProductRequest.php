<?php

namespace App\Http\Requests\Product;

use Illuminate\Foundation\Http\FormRequest;

class StoreProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Role check handled by middleware
    }

    public function rules(): array
    {
        return [
            'item_name' => 'required|string|max:255',
            'layer'     => 'required|integer|min:1',
            'density'   => 'required|numeric|min:0',
            'thickness' => 'required|numeric|min:0',
            'width'     => 'required|numeric|min:0',
            'is_active' => 'sometimes|boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'item_name.required' => 'Item name is required.',
            'layer.required'     => 'Number of layers is required.',
            'layer.integer'      => 'Layers must be a whole number.',
            'density.required'   => 'Density is required.',
            'thickness.required' => 'Thickness is required.',
            'width.required'     => 'Width is required.',
        ];
    }
}
