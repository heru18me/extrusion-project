<?php

namespace App\Http\Controllers\Web;

use App\Models\Customer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;
use Illuminate\Validation\Rule;

class CustomerController extends Controller
{
    public function index(): View
    {
        $customers = Customer::orderBy('name')->paginate(20);

        return view('customer.index', compact('customers'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:customers,name',
        ]);

        Customer::create($validated);

        return redirect()->back()->with('success', 'Customer added successfully.');
    }

    public function update(Request $request, Customer $customer): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('customers', 'name')->ignore($customer->id)],
        ]);

        $customer->update($validated);

        return redirect()->back()->with('success', 'Customer updated successfully.');
    }

    public function toggle(Customer $customer): RedirectResponse
    {
        $customer->is_active = !$customer->is_active;
        $customer->save();

        $message = $customer->is_active ? 'Customer activated.' : 'Customer deactivated.';

        return redirect()->back()->with('success', $message);
    }
}
