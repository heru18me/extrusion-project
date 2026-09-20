<?php

namespace App\Http\Controllers\Web;

use App\Models\Customer;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $selectedCustomer = $request->query('customer_id');

        $products = Product::with('customer')
            ->when($selectedCustomer, fn ($query) => $query->where('customer_id', $selectedCustomer))
            ->join('customers', 'customers.id', '=', 'products.customer_id')
            ->orderBy('customers.name')
            ->orderBy('products.item_name')
            ->select('products.*')
            ->paginate(20);

        $customers = Customer::orderBy('name')->get();

        return view('product.index', compact('products', 'customers', 'selectedCustomer'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->rules());

        Product::create($validated);

        return redirect()->back()->with('success', 'Product added successfully.');
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate($this->rules());

        $product->update($validated);

        return redirect()->back()->with('success', 'Product updated successfully.');
    }

    public function toggle(Product $product): RedirectResponse
    {
        $product->is_active = !$product->is_active;
        $product->save();

        $message = $product->is_active ? 'Product activated.' : 'Product deactivated.';

        return redirect()->back()->with('success', $message);
    }

    private function rules(): array
    {
        return [
            'customer_id'     => 'required|exists:customers,id',
            'item_name'       => 'required|string|max:255',
            'revision'        => 'required|string|max:10',
            'layer'           => 'required|integer|min:1',
            'density'         => 'required|numeric|min:0',
            'thickness'       => 'required|numeric|min:0',
            'width'           => 'required|numeric|min:0',
            'length_per_roll' => 'nullable|numeric|min:0',
            'plastic_type'    => 'required|string|max:100',
            'target_bur_min'  => 'nullable|numeric|min:0',
        ];
    }
}
