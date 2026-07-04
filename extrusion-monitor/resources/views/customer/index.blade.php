@extends('layouts.app')

@section('title', 'Customers')

@section('content')

    <div x-data="customerManager()">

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
            <h1 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Customers</h1>
            <button
                type="button"
                @click="openAdd()"
                class="inline-flex items-center px-4 py-2 rounded-md text-sm font-medium text-white
                       bg-primary-700 hover:bg-primary-800 dark:bg-primary-600 dark:hover:bg-primary-700
                       focus:outline-none focus:ring-2 focus:ring-primary-500 transition-colors"
            >
                Add customer
            </button>
        </div>

        {{-- ── Customer table ──────────────────────────────────────────────────── --}}
        <div class="rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                    <thead class="bg-gray-50 dark:bg-gray-900/40">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Name</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Status</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        @forelse ($customers as $customer)
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                                <td class="px-4 py-3 text-sm font-medium text-gray-900 dark:text-gray-100 whitespace-nowrap">
                                    {{ $customer->name }}
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    @if ($customer->is_active)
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
                                            @click="openEdit({{ $customer->id }}, @js($customer->name))"
                                            class="inline-flex items-center px-3 py-1.5 rounded-md text-xs font-medium
                                                   border border-gray-300 dark:border-gray-600
                                                   text-gray-700 dark:text-gray-300
                                                   hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors"
                                        >
                                            Edit
                                        </button>

                                        <form
                                            method="POST"
                                            action="{{ route('customer.toggle', $customer) }}"
                                            @if ($customer->is_active)
                                                onsubmit="return confirm('Deactivate this customer? Their products will still be accessible.')"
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
                                                {{ $customer->is_active ? 'Deactivate' : 'Activate' }}
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="px-4 py-10 text-center text-sm text-gray-500 dark:text-gray-400">
                                    No customers found
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- ── Pagination ──────────────────────────────────────────────────────── --}}
        <div class="mt-4">
            {{ $customers->links() }}
        </div>

        {{-- ── Add customer modal ──────────────────────────────────────────────── --}}
        <div
            x-show="addOpen"
            x-transition
            class="fixed inset-0 z-40 flex items-center justify-center p-4 bg-black/50"
            style="display: none"
        >
            <div
                @click.outside="closeAdd()"
                class="w-full max-w-md rounded-lg bg-white dark:bg-gray-800 shadow-lg p-5"
            >
                <h2 class="text-base font-semibold text-gray-900 dark:text-gray-100 mb-4">Add customer</h2>

                <form method="POST" action="{{ route('customer.store') }}">
                    @csrf
                    <input type="hidden" name="_form" value="add">

                    <div class="mb-4">
                        <label for="add_name" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                            Customer name
                        </label>
                        <input
                            type="text"
                            id="add_name"
                            name="name"
                            x-model="addName"
                            placeholder="Enter company name"
                            class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100
                                   shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm"
                        >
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
                            Save customer
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- ── Edit customer modal ─────────────────────────────────────────────── --}}
        <div
            x-show="editOpen"
            x-transition
            class="fixed inset-0 z-40 flex items-center justify-center p-4 bg-black/50"
            style="display: none"
        >
            <div
                @click.outside="closeEdit()"
                class="w-full max-w-md rounded-lg bg-white dark:bg-gray-800 shadow-lg p-5"
            >
                <h2 class="text-base font-semibold text-gray-900 dark:text-gray-100 mb-4">Edit customer</h2>

                <form method="POST" :action="editAction">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="_form" value="edit">
                    <input type="hidden" name="customer_id" :value="editId">

                    <div class="mb-4">
                        <label for="edit_name" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                            Customer name
                        </label>
                        <input
                            type="text"
                            id="edit_name"
                            name="name"
                            x-model="editName"
                            placeholder="Enter company name"
                            class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100
                                   shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm"
                        >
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
                            Save customer
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('customerManager', () => ({
                addOpen: @json($errors->any() && old('_form') === 'add'),
                editOpen: @json($errors->any() && old('_form') === 'edit'),
                addName: @json(old('_form') === 'add' ? old('name', '') : ''),
                editName: @json(old('_form') === 'edit' ? old('name', '') : ''),
                editId: @json(old('_form') === 'edit' ? old('customer_id') : null),
                editActionBase: '{{ url('/customers') }}',

                openAdd() {
                    this.addOpen = true;
                },
                closeAdd() {
                    this.addOpen = false;
                    this.addName = '';
                },
                openEdit(id, name) {
                    this.editId = id;
                    this.editName = name;
                    this.editOpen = true;
                },
                closeEdit() {
                    this.editOpen = false;
                },
                get editAction() {
                    return this.editId ? `${this.editActionBase}/${this.editId}` : this.editActionBase;
                },
            }));
        });
    </script>

@endsection
