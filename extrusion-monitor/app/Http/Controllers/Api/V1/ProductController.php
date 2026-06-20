<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Product\StoreProductRequest;
use App\Http\Requests\Product\UpdateProductRequest;
use App\Models\Product;
use Illuminate\Http\JsonResponse;

class ProductController extends Controller
{
    /**
     * GET /api/v1/products
     * [operator|admin]
     *
     * List semua produk aktif, diurutkan by item_name.
     */
    public function index(): JsonResponse
    {
        $products = Product::where('is_active', true)
            ->orderBy('item_name')
            ->get();

        return response()->json([
            'data' => $products->map(fn($p) => $this->formatProduct($p)),
        ]);
    }

    /**
     * POST /api/v1/products
     * [admin]
     *
     * Tambah produk baru.
     */
    public function store(StoreProductRequest $request): JsonResponse
    {
        $product = Product::create([
            'item_name' => $request->item_name,
            'layer'     => $request->layer,
            'density'   => $request->density,
            'thickness' => $request->thickness,
            'width'     => $request->width,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return response()->json([
            'message' => "Product {$product->item_name} created successfully.",
            'data'    => $this->formatProduct($product),
        ], 201);
    }

    /**
     * PUT /api/v1/products/{id}
     * [admin]
     *
     * Update detail produk.
     */
    public function update(UpdateProductRequest $request, int $id): JsonResponse
    {
        $product = Product::findOrFail($id);

        $product->update($request->only([
            'item_name',
            'layer',
            'density',
            'thickness',
            'width',
        ]));

        return response()->json([
            'message' => "Product {$product->item_name} updated.",
            'data'    => $this->formatProduct($product),
        ]);
    }

    /**
     * PATCH /api/v1/products/{id}/toggle
     * [admin]
     *
     * Aktifkan / nonaktifkan produk.
     * Produk tidak dihapus karena mungkin masih direferensikan oleh machine_logs.
     */
    public function toggle(int $id): JsonResponse
    {
        $product = Product::findOrFail($id);

        $newStatus = !$product->is_active;
        $product->update(['is_active' => $newStatus]);

        $statusText = $newStatus ? 'activated' : 'deactivated';

        return response()->json([
            'message' => "Product {$product->item_name} {$statusText}.",
            'data'    => $this->formatProduct($product),
        ]);
    }

    // ─── Private Helpers ─────────────────────────────────────────────────────

    private function formatProduct(Product $product): array
    {
        return [
            'id'        => $product->id,
            'item_name' => $product->item_name,
            'layer'     => $product->layer,
            'density'   => $product->density,
            'thickness' => $product->thickness,
            'width'     => $product->width,
            'is_active' => $product->is_active,
        ];
    }
}
