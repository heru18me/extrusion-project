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
            'customer_id'    => 'required|exists:customers,id',
            'item_name'      => 'required|string|max:255',
            'revision'       => 'required|string|max:10',
            'layer'          => 'required|integer|min:1',
            'density'        => 'required|numeric|min:0',
            'thickness'      => 'required|numeric|min:0',
            'width'          => 'required|numeric|min:0',
            'length_per_roll'=> 'nullable|numeric|min:0',
            'plastic_type'   => 'sometimes|string|max:50',
            'target_bur_min' => 'nullable|numeric|min:0',
            'is_active'      => 'sometimes|boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'customer_id.required' => 'Customer is required.',
            'customer_id.exists'   => 'Selected customer does not exist.',
            'item_name.required'   => 'Item name is required.',
            'revision.required'    => 'Revision is required.',
            'layer.required'       => 'Number of layers is required.',
            'layer.integer'        => 'Layers must be a whole number.',
            'density.required'     => 'Density is required.',
            'thickness.required'   => 'Thickness is required.',
            'width.required'       => 'Width is required.',
        ];
    }
}
