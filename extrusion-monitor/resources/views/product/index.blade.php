@extends('layouts.app')

@section('title', 'Products')

@section('content')

    <div x-data="productPage()">

        {{-- ── Flash success ───────────────────────────────────────────────────── --}}
        @if (session('success'))
            <div
                x-data="{ show: true }"
                x-init="setTimeout(() => show = false, 3000)"
                x-show="show"
                x-transition
                class="mb-4 rounded-md border border-green-200 dark:border-green-800
                       bg-green-50 dark:bg-green-900/30 px-4 py-3 text-sm text-green-700 dark:text-green-400"
            >
                {{ session('success') }}
            </div>
        @endif

        {{-- ── Validation errors ───────────────────────────────────────────────── --}}
        @if ($errors->any())
            <div class="mb-4 rounded-md border border-red-200 dark:border-red-800
                        bg-red-50 dark:bg-red-900/30 px-4 py-3 text-sm text-red-700 dark:text-red-400">
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- ── Page header ─────────────────────────────────────────────────────── --}}
        <div class="flex items-center justify-between mb-6">
            <h1 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Products</h1>
            <button
                type="button"
                @click="openAdd()"
                class="inline-flex items-center px-4 py-2 rounded-md text-sm font-medium text-white
                       bg-primary-700 hover:bg-primary-800 dark:bg-primary-600 dark:hover:bg-primary-700
                       focus:outline-none focus:ring-2 focus:ring-primary-500 transition-colors"
            >
                Add product
            </button>
        </div>

        {{-- ── Filter bar ──────────────────────────────────────────────────────── --}}
        <div class="rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 shadow-sm p-5 mb-6">
            <form method="GET" action="{{ route('products') }}" class="flex items-end gap-4">
                <div class="w-full max-w-xs">
                    <label for="customer_id" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                        Customer
                    </label>
                    <select
                        id="customer_id"
                        name="customer_id"
                        class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100
                               shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm"
                    >
                        <option value="">All customers</option>
                        @foreach ($customers as $customer)
                            <option value="{{ $customer->id }}" {{ (string) $selectedCustomer === (string) $customer->id ? 'selected' : '' }}>
                                {{ $customer->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <button
                    type="submit"
                    class="inline-flex items-center px-4 py-2 rounded-md text-sm font-medium text-white
                           bg-primary-700 hover:bg-primary-800 dark:bg-primary-600 dark:hover:bg-primary-700
                           focus:outline-none focus:ring-2 focus:ring-primary-500 transition-colors"
                >
                    Filter
                </button>
            </form>
        </div>

        {{-- ── Product table ───────────────────────────────────────────────────── --}}
        <div class="rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                    <thead class="bg-gray-50 dark:bg-gray-900/40">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Item Name</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Customer</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Revision</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Layers</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Status</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        @forelse ($products as $product)
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                                <td class="px-4 py-3 text-sm font-medium text-gray-900 dark:text-gray-100 whitespace-nowrap">
                                    {{ $product->item_name }}
                                </td>
                                <td class="px-4 py-3 text-sm text-gray-900 dark:text-gray-100 whitespace-nowrap">
                                    {{ $product->customer?->name ?? '—' }}
                                </td>
                                <td class="px-4 py-3 text-sm text-gray-500 dark:text-gray-400 whitespace-nowrap">
                                    {{ $product->revision }}
                                </td>
                                <td class="px-4 py-3 text-sm text-gray-500 dark:text-gray-400 whitespace-nowrap">
                                    {{ $product->layer }}
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    @if ($product->is_active)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold
                                                     bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-400">
                                            Active
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold
                                                     bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-400">
                                            Inactive
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-2">
                                        <button
                                            type="button"
                                            @click="openEdit({{ $product->id }}, @js([
                                                'customer_id'     => $product->customer_id,
                                                'item_name'       => $product->item_name,
                                                'revision'        => $product->revision,
                                                'layer'           => $product->layer,
                                                'density'         => $product->density,
                                                'thickness'       => $product->thickness,
                                                'width'           => $product->width,
                                                'length_per_roll' => $product->length_per_roll,
                                                'plastic_type'    => $product->plastic_type,
                                                'target_bur_min'  => $product->target_bur_min,
                                            ]))"
                                            class="inline-flex items-center px-3 py-1.5 rounded-md text-xs font-medium
                                                   border border-gray-300 dark:border-gray-600
                                                   text-gray-700 dark:text-gray-300
                                                   hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors"
                                        >
                                            Edit
                                        </button>

                                        <form
                                            method="POST"
                                            action="{{ route('product.toggle', $product) }}"
                                            @if ($product->is_active)
                                                onsubmit="return confirm('Deactivate this product?')"
                                            @endif
                                        >
                                            @csrf
                                            @method('PATCH')
                                            <button
                                                type="submit"
                                                class="inline-flex items-center px-3 py-1.5 rounded-md text-xs font-medium
                                                       border border-gray-300 dark:border-gray-600
                                                       text-gray-700 dark:text-gray-300
                                                       hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors"
                                            >
                                                {{ $product->is_active ? 'Deactivate' : 'Activate' }}
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-10 text-center text-sm text-gray-500 dark:text-gray-400">
                                    No products found
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- ── Pagination ──────────────────────────────────────────────────────── --}}
        <div class="mt-4">
            {{ $products->appends(request()->query())->links() }}
        </div>

        {{-- ── Add product modal ───────────────────────────────────────────────── --}}
        <div
            x-show="showAddModal"
            x-transition
            class="fixed inset-0 z-40 flex items-center justify-center p-4 bg-black/50"
            style="display: none"
        >
            <div
                @click.outside="closeAdd()"
                class="w-full max-w-lg rounded-lg bg-white dark:bg-gray-800 shadow-lg p-5 max-h-[90vh] overflow-y-auto"
            >
                <h2 class="text-base font-semibold text-gray-900 dark:text-gray-100 mb-4">Add product</h2>

                <form method="POST" action="{{ route('product.store') }}">
                    @csrf
                    <input type="hidden" name="_form" value="add">

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
                        <div class="sm:col-span-2">
                            <label for="add_customer_id" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                Customer
                            </label>
                            <select
                                id="add_customer_id"
                                name="customer_id"
                                class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100
                                       shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm"
                            >
                                <option value="">Select customer</option>
                                @foreach ($customers as $customer)
                                    <option value="{{ $customer->id }}">{{ $customer->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="sm:col-span-2">
                            <label for="add_item_name" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                Item name
                            </label>
                            <input
                                type="text"
                                id="add_item_name"
                                name="item_name"
                                placeholder="Enter item name"
                                class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100
                                       shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm"
                            >
                        </div>

                        <div>
                            <label for="add_revision" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                Revision
                            </label>
                            <input
                                type="text"
                                id="add_revision"
                                name="revision"
                                placeholder="e.g. A1"
                                class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100
                                       shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm"
                            >
                        </div>

                        <div>
                            <label for="add_layer" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                Layers
                            </label>
                            <input
                                type="number"
                                id="add_layer"
                                name="layer"
                                min="1"
                                step="1"
                                class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100
                                       shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm"
                            >
                        </div>

                        <div>
                            <label for="add_density" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                Density (g/cm³)
                            </label>
                            <input
                                type="number"
                                id="add_density"
                                name="density"
                                min="0"
                                step="any"
                                class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100
                                       shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm"
                            >
                        </div>

                        <div>
                            <label for="add_thickness" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                Thickness (µm)
                            </label>
                            <input
                                type="number"
                                id="add_thickness"
                                name="thickness"
                                min="0"
                                step="any"
                                class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100
                                       shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm"
                            >
                        </div>

                        <div>
                            <label for="add_width" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                Width (mm)
                            </label>
                            <input
                                type="number"
                                id="add_width"
                                name="width"
                                min="0"
                                step="any"
                                class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100
                                       shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm"
                            >
                        </div>

                        <div>
                            <label for="add_length_per_roll" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                Length per roll (m)
                            </label>
                            <input
                                type="number"
                                id="add_length_per_roll"
                                name="length_per_roll"
                                min="0"
                                step="any"
                                placeholder="Optional"
                                class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100
                                       shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm"
                            >
                        </div>

                        <div class="sm:col-span-2">
                            <label for="add_plastic_type" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                Plastic type
                            </label>
                            <input
                                type="text"
                                id="add_plastic_type"
                                name="plastic_type"
                                placeholder="e.g. PE"
                                class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100
                                       shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm"
                            >
                        </div>
                    </div>

                    <div class="mt-4 pt-4 border-t border-gray-200 dark:border-gray-700">
                        <h4 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-3">
                            Target Kualitas
                        </h4>
                        <div>
                            <label for="add_target_bur_min" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                Target BUR Min
                            </label>
                            <input
                                type="number"
                                id="add_target_bur_min"
                                name="target_bur_min"
                                step="0.001"
                                min="0"
                                placeholder="Kosongkan jika belum ditentukan"
                                class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100
                                       shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm"
                            >
                            <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">
                                Saran: HDPE = 3.3 · LDPE = 1.5 · Kosongkan jika belum ditentukan
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-3">
                        <button
                            type="button"
                            @click="closeAdd()"
                            class="inline-flex items-center px-4 py-2 rounded-md text-sm font-medium
                                   text-gray-700 dark:text-gray-300
                                   hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            class="inline-flex items-center px-4 py-2 rounded-md text-sm font-medium text-white
                                   bg-primary-700 hover:bg-primary-800 dark:bg-primary-600 dark:hover:bg-primary-700
                                   focus:outline-none focus:ring-2 focus:ring-primary-500 transition-colors"
                        >
                            Save product
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- ── Edit product modal ──────────────────────────────────────────────── --}}
        <div
            x-show="showEditModal"
            x-transition
            class="fixed inset-0 z-40 flex items-center justify-center p-4 bg-black/50"
            style="display: none"
        >
            <div
                @click.outside="closeEdit()"
                class="w-full max-w-lg rounded-lg bg-white dark:bg-gray-800 shadow-lg p-5 max-h-[90vh] overflow-y-auto"
            >
                <h2 class="text-base font-semibold text-gray-900 dark:text-gray-100 mb-4">Edit product</h2>

                <form method="POST" :action="`{{ url('/products') }}/${editId}`">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="_form" value="edit">
                    <input type="hidden" name="product_id" :value="editId">

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
                        <div class="sm:col-span-2">
                            <label for="edit_customer_id" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                Customer
                            </label>
                            <select
                                id="edit_customer_id"
                                name="customer_id"
                                x-bind:value="editData.customer_id"
                                class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100
                                       shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm"
                            >
                                <option value="">Select customer</option>
                                @foreach ($customers as $customer)
                                    <option value="{{ $customer->id }}">{{ $customer->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="sm:col-span-2">
                            <label for="edit_item_name" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                Item name
                            </label>
                            <input
                                type="text"
                                id="edit_item_name"
                                name="item_name"
                                x-bind:value="editData.item_name"
                                class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100
                                       shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm"
                            >
                        </div>

                        <div>
                            <label for="edit_revision" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                Revision
                            </label>
                            <input
                                type="text"
                                id="edit_revision"
                                name="revision"
                                x-bind:value="editData.revision"
                                class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100
                                       shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm"
                            >
                        </div>

                        <div>
                            <label for="edit_layer" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                Layers
                            </label>
                            <input
                                type="number"
                                id="edit_layer"
                                name="layer"
                                min="1"
                                step="1"
                                x-bind:value="editData.layer"
                                class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100
                                       shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm"
                            >
                        </div>

                        <div>
                            <label for="edit_density" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                Density (g/cm³)
                            </label>
                            <input
                                type="number"
                                id="edit_density"
                                name="density"
                                min="0"
                                step="any"
                                x-bind:value="editData.density"
                                class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100
                                       shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm"
                            >
                        </div>

                        <div>
                            <label for="edit_thickness" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                Thickness (µm)
                            </label>
                            <input
                                type="number"
                                id="edit_thickness"
                                name="thickness"
                                min="0"
                                step="any"
                                x-bind:value="editData.thickness"
                                class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100
                                       shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm"
                            >
                        </div>

                        <div>
                            <label for="edit_width" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                Width (mm)
                            </label>
                            <input
                                type="number"
                                id="edit_width"
                                name="width"
                                min="0"
                                step="any"
                                x-bind:value="editData.width"
                                class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100
                                       shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm"
                            >
                        </div>

                        <div>
                            <label for="edit_length_per_roll" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                Length per roll (m)
                            </label>
                            <input
                                type="number"
                                id="edit_length_per_roll"
                                name="length_per_roll"
                                min="0"
                                step="any"
                                placeholder="Optional"
                                x-bind:value="editData.length_per_roll"
                                class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100
                                       shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm"
                            >
                        </div>

                        <div class="sm:col-span-2">
                            <label for="edit_plastic_type" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                Plastic type
                            </label>
                            <input
                                type="text"
                                id="edit_plastic_type"
                                name="plastic_type"
                                x-bind:value="editData.plastic_type"
                                class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100
                                       shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm"
                            >
                        </div>
                    </div>

                    <div class="mt-4 pt-4 border-t border-gray-200 dark:border-gray-700">
                        <h4 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-3">
                            Target Kualitas
                        </h4>
                        <div>
                            <label for="edit_target_bur_min" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                Target BUR Min
                            </label>
                            <input
                                type="number"
                                id="edit_target_bur_min"
                                name="target_bur_min"
                                step="0.001"
                                min="0"
                                placeholder="Kosongkan jika belum ditentukan"
                                x-bind:value="editData.target_bur_min"
                                class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100
                                       shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm"
                            >
                            <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">
                                Saran: HDPE = 3.3 · LDPE = 1.5 · Kosongkan jika belum ditentukan
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-3">
                        <button
                            type="button"
                            @click="closeEdit()"
                            class="inline-flex items-center px-4 py-2 rounded-md text-sm font-medium
                                   text-gray-700 dark:text-gray-300
                                   hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            class="inline-flex items-center px-4 py-2 rounded-md text-sm font-medium text-white
                                   bg-primary-700 hover:bg-primary-800 dark:bg-primary-600 dark:hover:bg-primary-700
                                   focus:outline-none focus:ring-2 focus:ring-primary-500 transition-colors"
                        >
                            Save product
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('productPage', () => ({
                showAddModal: @json($errors->any() && old('_form') === 'add'),
                showEditModal: @json($errors->any() && old('_form') === 'edit'),
                editId: @json(old('_form') === 'edit' ? old('product_id') : null),
                editData: {
                    customer_id: @json(old('_form') === 'edit' ? old('customer_id', '') : ''),
                    item_name: @json(old('_form') === 'edit' ? old('item_name', '') : ''),
                    revision: @json(old('_form') === 'edit' ? old('revision', '') : ''),
                    layer: @json(old('_form') === 'edit' ? old('layer', '') : ''),
                    density: @json(old('_form') === 'edit' ? old('density', '') : ''),
                    thickness: @json(old('_form') === 'edit' ? old('thickness', '') : ''),
                    width: @json(old('_form') === 'edit' ? old('width', '') : ''),
                    length_per_roll: @json(old('_form') === 'edit' ? old('length_per_roll', '') : ''),
                    plastic_type: @json(old('_form') === 'edit' ? old('plastic_type', '') : ''),
                    target_bur_min: @json(old('_form') === 'edit' ? old('target_bur_min', '') : ''),
                },

                openAdd() {
                    this.showAddModal = true;
                },
                closeAdd() {
                    this.showAddModal = false;
                },
                openEdit(id, data) {
                    this.editId = id;
                    this.editData = data;
                    this.showEditModal = true;
                },
                closeEdit() {
                    this.showEditModal = false;
                },
            }));
        });
    </script>

@endsection
