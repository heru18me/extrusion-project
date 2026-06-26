<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\StoreCustomerRequest;
use App\Http\Requests\Customer\UpdateCustomerRequest;
use App\Models\Customer;
use Illuminate\Http\JsonResponse;

class CustomerController extends Controller
{
    /**
     * GET /api/v1/customers
     * [operator|admin]
     *
     * List semua customer aktif, diurutkan by name.
     */
    public function index(): JsonResponse
    {
        $customers = Customer::where('is_active', true)
            ->orderBy('name')
            ->get();

        return response()->json([
            'data' => $customers->map(fn($c) => $this->formatCustomer($c)),
        ]);
    }

    /**
     * POST /api/v1/customers
     * [admin]
     *
     * Tambah customer baru.
     */
    public function store(StoreCustomerRequest $request): JsonResponse
    {
        $customer = Customer::create([
            'name'      => $request->name,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return response()->json([
            'message' => 'Customer added successfully.',
            'data'    => ['id' => $customer->id],
        ], 201);
    }

    /**
     * PUT /api/v1/customers/{customer}
     * [admin]
     *
     * Update nama customer.
     */
    public function update(UpdateCustomerRequest $request, Customer $customer): JsonResponse
    {
        $customer->update([
            'name' => $request->name,
        ]);

        return response()->json([
            'message' => 'Customer updated successfully.',
        ]);
    }

    /**
     * PATCH /api/v1/customers/{customer}/toggle
     * [admin]
     *
     * Aktifkan / nonaktifkan customer.
     */
    public function toggle(Customer $customer): JsonResponse
    {
        $newStatus  = !$customer->is_active;
        $customer->update(['is_active' => $newStatus]);

        $statusText = $newStatus ? 'activated' : 'deactivated';

        return response()->json([
            'message' => "Customer {$statusText} successfully.",
        ]);
    }

    // ─── Private Helpers ─────────────────────────────────────────────────────

    private function formatCustomer(Customer $customer): array
    {
        return [
            'id'        => $customer->id,
            'name'      => $customer->name,
            'is_active' => $customer->is_active,
        ];
    }
}
