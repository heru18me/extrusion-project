<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Product\ImportProductRequest;
use App\Http\Requests\Product\StoreProductRequest;
use App\Http\Requests\Product\UpdateProductRequest;
use App\Models\Product;
use App\Services\ProductImportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    /**
     * GET /api/v1/products
     * GET /api/v1/products?customer_id={id}
     * [operator|admin]
     *
     * List produk aktif. Filter opsional by customer_id.
     * customer_name di-load via eager loading (no N+1).
     */
    public function index(Request $request): JsonResponse
    {
        $query = Product::with('customer')
            ->where('is_active', true)
            ->orderBy('item_name');

        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->integer('customer_id'));
        }

        $products = $query->get();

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
            'customer_id'     => $request->customer_id,
            'item_name'       => $request->item_name,
            'revision'        => $request->revision,
            'layer'           => $request->layer,
            'density'         => $request->density,
            'thickness'       => $request->thickness,
            'width'           => $request->width,
            'length_per_roll' => $request->length_per_roll,
            'plastic_type'    => $request->input('plastic_type', 'PE'),
            'target_bur_min'  => $request->target_bur_min,
            'is_active'       => $request->boolean('is_active', true),
        ]);

        $product->load('customer');

        return response()->json([
            'message' => 'Product added successfully.',
            'data'    => ['id' => $product->id],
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
            'customer_id',
            'item_name',
            'revision',
            'layer',
            'density',
            'thickness',
            'width',
            'length_per_roll',
            'plastic_type',
            'target_bur_min',
        ]));

        return response()->json([
            'message' => 'Product updated successfully.',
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
            'message' => "Product {$statusText} successfully.",
        ]);
    }

    /**
     * POST /api/v1/products/import
     * [admin]
     *
     * Import produk dari file Excel (.xlsx/.xls).
     * Kolom wajib: customer_name, item_name, revision, layer, density,
     *   thickness, width, length_per_roll, plastic_type
     */
    public function import(ImportProductRequest $request, ProductImportService $service): JsonResponse
    {
        $result = $service->import($request->file('file'));

        return response()->json([
            'message' => 'Import completed.',
            'data'    => [
                'imported' => $result['imported'],
                'skipped'  => $result['skipped'],
                'errors'   => $result['errors'],
            ],
        ]);
    }

    // ─── Private Helpers ─────────────────────────────────────────────────────

    private function formatProduct(Product $product): array
    {
        return [
            'id'             => $product->id,
            'customer_id'    => $product->customer_id,
            'customer_name'  => $product->customer?->name,
            'item_name'      => $product->item_name,
            'revision'       => $product->revision,
            'layer'          => $product->layer,
            'density'        => $product->density,
            'thickness'      => $product->thickness,
            'width'          => $product->width,
            'length_per_roll'=> $product->length_per_roll,
            'plastic_type'   => $product->plastic_type,
            'target_bur_min' => $product->target_bur_min,
            'is_active'      => $product->is_active,
        ];
    }
}
