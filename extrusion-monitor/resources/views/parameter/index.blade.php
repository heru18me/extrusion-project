@extends('layouts.app')

@section('title', 'Parameter')

@section('content')

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('parameterForm', () => ({
                machineId: null,
                machineData: null,
                machineStatus: true,
                customerId: null,
                products: [],
                heaterValues: {},
                isLoadingMachine: false,
                isLoadingProducts: false,
                isSubmitting: false,
                rpm: '',
                lineSpeed: '',
                blowerHz: '',
                stabilizerSize: '',

                // Product searchable dropdown (options load dynamically)
                productSearch: '',
                productOpen: false,
                selectedProduct: { id: null, label: 'Select a customer first' },

                // Downtime quick remarks
                offNote: '',
                quickRemarks: [
                    'Change mesh filter',
                    'Cleaning machine',
                    'Die lips problem',
                    'No material',
                    'Mechanical issue',
                    'Power outage',
                    'Scheduled maintenance',
                    'Other',
                ],

                selectRemark(remark) {
                    this.offNote = remark;
                },

                onMachineChange() {
                    if (!this.machineId) {
                        this.machineData = null;
                        return;
                    }

                    this.isLoadingMachine = true;
                    fetch(`/parameter/machine/${this.machineId}/data`)
                        .then(r => r.json())
                        .then(data => {
                            this.machineData = data;
                            this.heaterValues = {};
                        })
                        .finally(() => this.isLoadingMachine = false);
                },

                onCustomerChange() {
                    this.selectedProduct = { id: null, label: 'Select a customer first' };
                    this.productSearch = '';

                    if (!this.customerId) {
                        this.products = [];
                        return;
                    }

                    this.isLoadingProducts = true;
                    fetch(`/parameter/products/${this.customerId}`)
                        .then(r => r.json())
                        .then(data => {
                            this.products = data;
                            this.selectedProduct = { id: null, label: 'Select product' };
                        })
                        .finally(() => this.isLoadingProducts = false);
                },

                get filteredProducts() {
                    if (!this.products.length) return [];
                    if (!this.productSearch) return this.products;
                    const q = this.productSearch.toLowerCase();
                    return this.products.filter(p => p.name.toLowerCase().includes(q));
                },

                selectProduct(product) {
                    this.selectedProduct = { id: product.id, label: product.name };
                    this.productOpen = false;
                    this.productSearch = '';
                },

                getHeaterGroups() {
                    return this.machineData?.heater_groups ?? [];
                },

                allHeatersFilledWhenOn() {
                    if (!this.machineStatus) {
                        return true;
                    }

                    if (!this.machineData || !this.machineData.heater_groups.length) {
                        return true;
                    }

                    const allZones = this.machineData.heater_groups.flatMap(g => g.zones);

                    return allZones.every(z => this.heaterValues[z.id] && this.heaterValues[z.id] !== '');
                },
            }));

            Alpine.data('searchableSelect', (config) => ({
                open: false,
                search: '',
                selected: { id: config.defaultId ?? null, label: config.defaultLabel ?? config.placeholder },
                options: config.options ?? [],
                placeholder: config.placeholder ?? 'Select...',
                inputName: config.inputName,

                get filtered() {
                    if (!this.search) return this.options;
                    const q = this.search.toLowerCase();
                    return this.options.filter(o => o.label.toLowerCase().includes(q));
                },

                select(option) {
                    this.selected = option;
                    this.open = false;
                    this.search = '';
                    this.$dispatch('select-changed', { name: this.inputName, value: option.id });
                },

                clear() {
                    this.selected = { id: null, label: this.placeholder };
                    this.open = false;
                    this.search = '';
                    this.$dispatch('select-changed', { name: this.inputName, value: null });
                },
            }));
        });
    </script>

    <div class="max-w-lg mx-auto px-4 py-6">

        <div class="mb-6">
            <h1 class="text-lg font-semibold text-gray-800 dark:text-gray-100">Parameter Input</h1>
            <p class="text-sm text-gray-400 dark:text-gray-500">Input parameter mesin secara manual</p>
        </div>

        @if (session('success'))
            <div class="bg-green-50 dark:bg-green-950/30 border border-green-200 dark:border-green-800
                        rounded-xl p-4 mb-4 text-green-700 dark:text-green-400">
                ✓ {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="bg-red-50 dark:bg-red-950/30 border border-red-200 dark:border-red-800
                        rounded-xl p-4 mb-4 text-red-700 dark:text-red-400">
                <ul class="list-disc list-inside">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div x-data="parameterForm"
             @select-changed.window="
                 if ($event.detail.name === 'machine_id') { machineId = $event.detail.value; onMachineChange(); }
                 if ($event.detail.name === 'customer_id') { customerId = $event.detail.value; onCustomerChange(); }
             ">
            <form action="{{ route('parameter.store') }}" method="POST">
                @csrf

                {{-- SECTION 1: Machine Setup --}}
                <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 p-4 mb-4">
                    <div class="flex items-center gap-2 mb-4">
                        <svg class="w-5 h-5 text-blue-700 dark:text-blue-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        <h2 class="font-semibold text-gray-800 dark:text-white">Machine Setup</h2>
                    </div>

                    <label class="block text-sm text-gray-600 dark:text-gray-400 mb-1">Machine</label>
                    <div x-data="searchableSelect({
                            inputName: 'machine_id',
                            placeholder: 'Select machine...',
                            options: {{ \Illuminate\Support\Js::from($machines->map(fn ($m) => ['id' => $m->id, 'label' => $m->machine_number])) }}
                        })"
                        class="relative mb-3">
                        <input type="hidden" :name="inputName" :value="selected.id ?? ''">

                        <button type="button" @click="open = !open"
                            class="w-full flex items-center justify-between border border-gray-200 dark:border-gray-600
                                   rounded-xl px-3 py-2 bg-white dark:bg-gray-700 text-left
                                   text-gray-900 dark:text-white focus:outline-none focus:border-blue-500">
                            <span x-text="selected.label"
                                  :class="selected.id ? 'text-gray-900 dark:text-white' : 'text-gray-400 dark:text-gray-500'">
                            </span>
                            <svg class="w-4 h-4 text-gray-400 transition-transform" :class="open ? 'rotate-180' : ''"
                                 fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>

                        <div x-show="open" x-transition @click.outside="open = false; search = ''"
                             class="absolute z-50 w-full mt-1 bg-white dark:bg-gray-800 border border-gray-200
                                    dark:border-gray-700 rounded-xl shadow-lg overflow-hidden">
                            <div class="p-2 border-b border-gray-100 dark:border-gray-700">
                                <div class="flex items-center gap-2 px-2 py-1 bg-gray-50 dark:bg-gray-700 rounded-lg">
                                    <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                              d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0"/>
                                    </svg>
                                    <input type="text" x-model="search" placeholder="Search..."
                                           class="flex-1 bg-transparent text-sm outline-none text-gray-900 dark:text-white
                                                  placeholder-gray-400">
                                </div>
                            </div>
                            <ul class="max-h-48 overflow-y-auto py-1">
                                <template x-for="option in filtered" :key="option.id">
                                    <li @click="select(option)"
                                        :class="selected.id === option.id ? 'bg-blue-50 dark:bg-blue-900/30 text-blue-700 dark:text-blue-300' : 'text-gray-900 dark:text-white hover:bg-gray-50 dark:hover:bg-gray-700'"
                                        class="px-4 py-2 text-sm cursor-pointer transition-colors">
                                        <span x-text="option.label"></span>
                                    </li>
                                </template>
                                <li x-show="filtered.length === 0"
                                    class="px-4 py-3 text-sm text-gray-400 text-center">
                                    No results found
                                </li>
                            </ul>
                        </div>
                    </div>

                    <label class="block text-sm text-gray-600 dark:text-gray-400 mb-1">Operator</label>
                    <div x-data="searchableSelect({
                            inputName: 'operator_id',
                            placeholder: 'Select operator...',
                            options: {{ \Illuminate\Support\Js::from($users->map(fn ($u) => ['id' => $u->id, 'label' => $u->name . ' (' . $u->operator_number . ')'])) }}
                        })"
                        class="relative mb-3">
                        <input type="hidden" :name="inputName" :value="selected.id ?? ''">

                        <button type="button" @click="open = !open"
                            class="w-full flex items-center justify-between border border-gray-200 dark:border-gray-600
                                   rounded-xl px-3 py-2 bg-white dark:bg-gray-700 text-left
                                   text-gray-900 dark:text-white focus:outline-none focus:border-blue-500">
                            <span x-text="selected.label"
                                  :class="selected.id ? 'text-gray-900 dark:text-white' : 'text-gray-400 dark:text-gray-500'">
                            </span>
                            <svg class="w-4 h-4 text-gray-400 transition-transform" :class="open ? 'rotate-180' : ''"
                                 fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>

                        <div x-show="open" x-transition @click.outside="open = false; search = ''"
                             class="absolute z-50 w-full mt-1 bg-white dark:bg-gray-800 border border-gray-200
                                    dark:border-gray-700 rounded-xl shadow-lg overflow-hidden">
                            <div class="p-2 border-b border-gray-100 dark:border-gray-700">
                                <div class="flex items-center gap-2 px-2 py-1 bg-gray-50 dark:bg-gray-700 rounded-lg">
                                    <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                              d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0"/>
                                    </svg>
                                    <input type="text" x-model="search" placeholder="Search..."
                                           class="flex-1 bg-transparent text-sm outline-none text-gray-900 dark:text-white
                                                  placeholder-gray-400">
                                </div>
                            </div>
                            <ul class="max-h-48 overflow-y-auto py-1">
                                <template x-for="option in filtered" :key="option.id">
                                    <li @click="select(option)"
                                        :class="selected.id === option.id ? 'bg-blue-50 dark:bg-blue-900/30 text-blue-700 dark:text-blue-300' : 'text-gray-900 dark:text-white hover:bg-gray-50 dark:hover:bg-gray-700'"
                                        class="px-4 py-2 text-sm cursor-pointer transition-colors">
                                        <span x-text="option.label"></span>
                                    </li>
                                </template>
                                <li x-show="filtered.length === 0"
                                    class="px-4 py-3 text-sm text-gray-400 text-center">
                                    No results found
                                </li>
                            </ul>
                        </div>
                    </div>

                    <label class="block text-sm text-gray-600 dark:text-gray-400 mb-1">Shift</label>
                    <select name="shift" required
                        class="border border-gray-200 dark:border-gray-600 rounded-xl px-3 py-2
                               bg-white dark:bg-gray-700 text-gray-900 dark:text-white
                               focus:border-blue-500 focus:ring-1 focus:ring-blue-500 outline-none
                               w-full transition-colors">
                        <option value="">Pilih shift...</option>
                        <option value="1">Morning shift</option>
                        <option value="2">Night shift</option>
                    </select>
                </div>

                {{-- SECTION 2: Machine Status --}}
                <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 p-4 mb-4">
                    <div class="flex items-center gap-2 mb-4">
                        <svg class="w-5 h-5 text-blue-700 dark:text-blue-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5.636 5.636a9 9 0 1012.728 0M12 3v9" />
                        </svg>
                        <h2 class="font-semibold text-gray-800 dark:text-white">Machine status</h2>
                    </div>

                    <div class="flex items-center gap-4">
                        <button type="button" @click="machineStatus = !machineStatus"
                            :class="machineStatus ? 'bg-green-500' : 'bg-gray-300 dark:bg-gray-600'"
                            class="relative w-16 h-8 rounded-full transition-colors duration-200">
                            <span :class="machineStatus ? 'translate-x-8' : 'translate-x-1'"
                                class="block w-6 h-6 bg-white rounded-full shadow transition-transform duration-200">
                            </span>
                        </button>
                        <span x-text="machineStatus ? 'Running' : 'Stopped'"
                            :class="machineStatus ? 'text-green-600 dark:text-green-400' : 'text-red-500'"
                            class="font-medium">
                        </span>
                        <input type="hidden" name="machine_status" :value="machineStatus ? '1' : '0'">
                    </div>

                    <div x-show="!machineStatus" x-transition class="mt-4">
                        <label class="block text-sm text-gray-600 dark:text-gray-400 mb-2">
                            Downtime reason <span class="text-red-500">*</span>
                        </label>

                        <div class="flex flex-wrap gap-2 mb-3">
                            <template x-for="remark in quickRemarks" :key="remark">
                                <button type="button" @click="selectRemark(remark)"
                                    :class="offNote === remark
                                        ? 'bg-blue-700 text-white border-blue-700 dark:bg-blue-600 dark:border-blue-600'
                                        : 'bg-white dark:bg-gray-700 text-gray-700 dark:text-gray-300 border-gray-200 dark:border-gray-600 hover:border-blue-400'"
                                    class="px-3 py-1.5 text-xs rounded-full border transition-colors duration-150 font-medium">
                                    <span x-text="remark"></span>
                                </button>
                            </template>
                        </div>

                        <textarea name="off_note" x-model="offNote" rows="3"
                            :required="!machineStatus"
                            placeholder="Describe why the machine is stopped"
                            class="w-full border border-gray-200 dark:border-gray-600 rounded-xl px-3 py-2
                                   bg-white dark:bg-gray-700 text-gray-900 dark:text-white
                                   placeholder-gray-400 focus:outline-none focus:border-blue-500
                                   focus:ring-1 focus:ring-blue-500 resize-none transition-colors"></textarea>
                    </div>
                </div>

                {{-- SECTION 3: Product --}}
                <div x-show="machineStatus" x-transition class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 p-4 mb-4">
                    <div class="flex items-center gap-2 mb-4">
                        <svg class="w-5 h-5 text-blue-700 dark:text-blue-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375C2.754 3.75 2.25 4.254 2.25 4.875v1.5c0 .621.504 1.125 1.125 1.125z" />
                        </svg>
                        <h2 class="font-semibold text-gray-800 dark:text-white">Product</h2>
                    </div>

                    <label class="block text-sm text-gray-600 dark:text-gray-400 mb-1">Customer</label>
                    <div x-data="searchableSelect({
                            inputName: 'customer_id',
                            placeholder: 'Select customer...',
                            options: {{ \Illuminate\Support\Js::from($customers->map(fn ($c) => ['id' => $c->id, 'label' => $c->name])) }}
                        })"
                        class="relative mb-3">
                        <input type="hidden" :name="inputName" :value="selected.id ?? ''">

                        <button type="button" @click="open = !open"
                            class="w-full flex items-center justify-between border border-gray-200 dark:border-gray-600
                                   rounded-xl px-3 py-2 bg-white dark:bg-gray-700 text-left
                                   text-gray-900 dark:text-white focus:outline-none focus:border-blue-500">
                            <span x-text="selected.label"
                                  :class="selected.id ? 'text-gray-900 dark:text-white' : 'text-gray-400 dark:text-gray-500'">
                            </span>
                            <svg class="w-4 h-4 text-gray-400 transition-transform" :class="open ? 'rotate-180' : ''"
                                 fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>

                        <div x-show="open" x-transition @click.outside="open = false; search = ''"
                             class="absolute z-50 w-full mt-1 bg-white dark:bg-gray-800 border border-gray-200
                                    dark:border-gray-700 rounded-xl shadow-lg overflow-hidden">
                            <div class="p-2 border-b border-gray-100 dark:border-gray-700">
                                <div class="flex items-center gap-2 px-2 py-1 bg-gray-50 dark:bg-gray-700 rounded-lg">
                                    <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                              d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0"/>
                                    </svg>
                                    <input type="text" x-model="search" placeholder="Search..."
                                           class="flex-1 bg-transparent text-sm outline-none text-gray-900 dark:text-white
                                                  placeholder-gray-400">
                                </div>
                            </div>
                            <ul class="max-h-48 overflow-y-auto py-1">
                                <template x-for="option in filtered" :key="option.id">
                                    <li @click="select(option)"
                                        :class="selected.id === option.id ? 'bg-blue-50 dark:bg-blue-900/30 text-blue-700 dark:text-blue-300' : 'text-gray-900 dark:text-white hover:bg-gray-50 dark:hover:bg-gray-700'"
                                        class="px-4 py-2 text-sm cursor-pointer transition-colors">
                                        <span x-text="option.label"></span>
                                    </li>
                                </template>
                                <li x-show="filtered.length === 0"
                                    class="px-4 py-3 text-sm text-gray-400 text-center">
                                    No results found
                                </li>
                            </ul>
                        </div>
                    </div>

                    <label class="block text-sm text-gray-600 dark:text-gray-400 mb-1">Item name</label>
                    <div class="relative">
                        <input type="hidden" name="product_id" :value="selectedProduct.id ?? ''">

                        <button type="button" @click="productOpen = !productOpen" :disabled="!customerId || isLoadingProducts"
                            class="w-full flex items-center justify-between border border-gray-200 dark:border-gray-600
                                   rounded-xl px-3 py-2 bg-white dark:bg-gray-700 text-left
                                   text-gray-900 dark:text-white focus:outline-none focus:border-blue-500 disabled:opacity-50">
                            <span x-text="isLoadingProducts ? 'Loading...' : selectedProduct.label"
                                  :class="selectedProduct.id ? 'text-gray-900 dark:text-white' : 'text-gray-400 dark:text-gray-500'">
                            </span>
                            <svg class="w-4 h-4 text-gray-400 transition-transform" :class="productOpen ? 'rotate-180' : ''"
                                 fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>

                        <div x-show="productOpen" x-transition @click.outside="productOpen = false; productSearch = ''"
                             class="absolute z-50 w-full mt-1 bg-white dark:bg-gray-800 border border-gray-200
                                    dark:border-gray-700 rounded-xl shadow-lg overflow-hidden">
                            <div class="p-2 border-b border-gray-100 dark:border-gray-700">
                                <div class="flex items-center gap-2 px-2 py-1 bg-gray-50 dark:bg-gray-700 rounded-lg">
                                    <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                              d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0"/>
                                    </svg>
                                    <input type="text" x-model="productSearch" placeholder="Search..."
                                           class="flex-1 bg-transparent text-sm outline-none text-gray-900 dark:text-white
                                                  placeholder-gray-400">
                                </div>
                            </div>
                            <ul class="max-h-48 overflow-y-auto py-1">
                                <template x-for="product in filteredProducts" :key="product.id">
                                    <li @click="selectProduct(product)"
                                        :class="selectedProduct.id === product.id ? 'bg-blue-50 dark:bg-blue-900/30 text-blue-700 dark:text-blue-300' : 'text-gray-900 dark:text-white hover:bg-gray-50 dark:hover:bg-gray-700'"
                                        class="px-4 py-2 text-sm cursor-pointer transition-colors">
                                        <span x-text="product.name"></span>
                                    </li>
                                </template>
                                <li x-show="filteredProducts.length === 0"
                                    class="px-4 py-3 text-sm text-gray-400 text-center">
                                    No results found
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>

                {{-- SECTION 4: Heater Zones --}}
                <div x-show="machineStatus && machineData && machineData.heater_groups.length > 0"
                     x-transition class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 p-4 mb-4">
                    <div class="flex items-center gap-2 mb-4">
                        <svg class="w-5 h-5 text-blue-700 dark:text-blue-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.362 5.214A8.252 8.252 0 0112 21 8.25 8.25 0 016.038 7.048 8.287 8.287 0 009 9.6a8.983 8.983 0 013.361-6.867 8.21 8.21 0 003 2.48z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12.75 15a2.25 2.25 0 11-4.5 0c0-1.152.26-2.243.723-3.218C9.309 10.923 10.348 10.5 11 10.5c0 1.152-.26 2.243-.723 3.218.53-.014.79-.014.723 1.282z" />
                        </svg>
                        <h2 class="font-semibold text-gray-800 dark:text-white">Heater Zones</h2>
                    </div>

                    <div x-show="isLoadingMachine" class="text-sm text-gray-500">Loading zones...</div>

                    <template x-for="group in getHeaterGroups()" :key="group.screw_name ?? 'single'">
                        <div class="mb-4">
                            <template x-if="group.screw_name">
                                <div class="text-xs font-semibold text-blue-600 dark:text-blue-400 uppercase tracking-wider mb-2"
                                     x-text="'── ' + group.screw_name + ' ──'">
                                </div>
                            </template>

                            <div class="grid grid-cols-3 gap-2">
                                <template x-for="zone in group.zones" :key="zone.id">
                                    <div>
                                        <label class="text-xs text-gray-500 dark:text-gray-400 block mb-1" x-text="zone.zone_name"></label>
                                        <input type="number"
                                            :name="'heater_values[' + zone.id + '][temperature]'"
                                            x-model="heaterValues[zone.id]"
                                            :placeholder="zone.zone_name"
                                            min="0" max="999" step="0.1"
                                            :required="machineStatus"
                                            class="w-full text-center border border-gray-200 dark:border-gray-600 rounded-xl px-2 py-2 text-sm
                                                   bg-white dark:bg-gray-700 text-gray-900 dark:text-white
                                                   focus:border-blue-500 focus:ring-1 focus:ring-blue-500 outline-none transition-colors">
                                        <input type="hidden"
                                            :name="'heater_values[' + zone.id + '][heater_config_id]'"
                                            :value="zone.id">
                                    </div>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>

                {{-- SECTION 5: Machine Parameters --}}
                <div x-show="machineStatus" x-transition class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 p-4 mb-4">
                    <div class="flex items-center gap-2 mb-4">
                        <svg class="w-5 h-5 text-blue-700 dark:text-blue-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6h9.75M10.5 6a1.5 1.5 0 11-3 0m3 0a1.5 1.5 0 10-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-9.75 0h9.75" />
                        </svg>
                        <h2 class="font-semibold text-gray-800 dark:text-white">Machine Parameters</h2>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="text-sm text-gray-600 dark:text-gray-400">RPM</label>
                            <input type="number" name="rpm" x-model="rpm" placeholder="0.0"
                                min="0" step="0.1"
                                class="w-full border border-gray-200 dark:border-gray-600 rounded-xl px-3 py-2 mt-1
                                       bg-white dark:bg-gray-700 text-gray-900 dark:text-white
                                       focus:border-blue-500 focus:ring-1 focus:ring-blue-500 outline-none transition-colors">
                        </div>
                        <div>
                            <label class="text-sm text-gray-600 dark:text-gray-400">Line speed (m/min)</label>
                            <input type="number" name="line_speed" x-model="lineSpeed" placeholder="0.0"
                                min="0" step="0.1"
                                class="w-full border border-gray-200 dark:border-gray-600 rounded-xl px-3 py-2 mt-1
                                       bg-white dark:bg-gray-700 text-gray-900 dark:text-white
                                       focus:border-blue-500 focus:ring-1 focus:ring-blue-500 outline-none transition-colors">
                        </div>
                        <div>
                            <label class="text-sm text-gray-600 dark:text-gray-400">Blower (Hz)</label>
                            <input type="number" name="blower_hz" x-model="blowerHz" placeholder="0.0"
                                min="0" step="0.1"
                                class="w-full border border-gray-200 dark:border-gray-600 rounded-xl px-3 py-2 mt-1
                                       bg-white dark:bg-gray-700 text-gray-900 dark:text-white
                                       focus:border-blue-500 focus:ring-1 focus:ring-blue-500 outline-none transition-colors">
                        </div>
                        <div>
                            <label class="text-sm text-gray-600 dark:text-gray-400">Stabilizer (mm)</label>
                            <input type="number" name="stabilizer_size" x-model="stabilizerSize" placeholder="0.0"
                                min="0" step="0.1"
                                class="w-full border border-gray-200 dark:border-gray-600 rounded-xl px-3 py-2 mt-1
                                       bg-white dark:bg-gray-700 text-gray-900 dark:text-white
                                       focus:border-blue-500 focus:ring-1 focus:ring-blue-500 outline-none transition-colors">
                        </div>
                    </div>
                </div>

                <button type="submit"
                    :disabled="isSubmitting || !machineId"
                    @click="isSubmitting = true"
                    class="w-full bg-blue-700 hover:bg-blue-800 text-white font-semibold py-3 px-6
                           rounded-2xl transition-colors duration-200 disabled:opacity-50 disabled:cursor-not-allowed
                           dark:bg-blue-600 dark:hover:bg-blue-700">
                    <span x-show="!isSubmitting">Simpan Parameter</span>
                    <span x-show="isSubmitting">Menyimpan...</span>
                </button>
            </form>
        </div>
    </div>

@endsection
