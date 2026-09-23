@extends('layouts.app')

@section('title', 'Edit Parameter')

@section('content')

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('parameterForm', () => ({
                machineId: {{ $log->machine_id }},
                machineData: {{ $machineData ? \Illuminate\Support\Js::from($machineData) : 'null' }},
                machineStatus: {{ $log->machine_status ? 'true' : 'false' }},
                customerId: {{ $log->product?->customer_id ?? 'null' }},
                products: {{ \Illuminate\Support\Js::from($products) }},
                heaterValues: {{ \Illuminate\Support\Js::from($log->heaterValues->mapWithKeys(fn ($hv) => [$hv->heater_config_id => $hv->temperature_celsius])) }},
                isLoadingMachine: false,
                isLoadingProducts: false,
                rpm: '{{ $log->rpm ?? '' }}',
                lineSpeed: '{{ $log->line_speed ?? '' }}',
                blowerHz: '{{ $log->blower_hz ?? '' }}',
                stabilizerSize: '{{ $log->stabilizer_size ?? '' }}',

                // Product searchable dropdown (options load dynamically)
                productSearch: '',
                productOpen: false,
                productLabel: {{ \Illuminate\Support\Js::from($log->product?->item_name ?? ($log->product?->customer_id ? 'Select product' : 'Select a customer first')) }},
                selectedProduct: {{ $log->product ? \Illuminate\Support\Js::from([
                    'id' => $log->product->id,
                    'name' => $log->product->item_name,
                    'layer' => $log->product->layer,
                    'density' => $log->product->density,
                    'thickness' => $log->product->thickness,
                    'width' => $log->product->width,
                    'plastic_type' => $log->product->plastic_type,
                    'target_bur_min' => $log->product->target_bur_min,
                ]) : 'null' }},

                // Downtime quick remarks (multi-select, toggled)
                selectedRemarks: {{ json_encode($log->off_note ? [$log->off_note] : []) }},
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

                toggleRemark(remark) {
                    const idx = this.selectedRemarks.indexOf(remark);
                    if (idx >= 0) {
                        this.selectedRemarks.splice(idx, 1);
                    } else {
                        this.selectedRemarks.push(remark);
                    }
                },

                isRemarkSelected(remark) {
                    return this.selectedRemarks.includes(remark);
                },

                get offNoteValue() {
                    return this.selectedRemarks.join(', ');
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
                    this.selectedProduct = null;
                    this.productLabel = 'Select a customer first';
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
                            this.productLabel = 'Select product';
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
                    this.selectedProduct = product;
                    this.productLabel = product.name;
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

                // Capacity bars
                get rpmCapacity() {
                    if (!this.machineData || this.machineData.max_rpm <= 0 || !this.rpm) return null;
                    return Math.min((parseFloat(this.rpm) / this.machineData.max_rpm) * 100, 100);
                },
                get speedCapacity() {
                    if (!this.machineData || this.machineData.max_line_speed <= 0 || !this.lineSpeed) return null;
                    return Math.min((parseFloat(this.lineSpeed) / this.machineData.max_line_speed) * 100, 100);
                },
                get blowerCapacity() {
                    if (!this.machineData || this.machineData.max_blower_hz <= 0 || !this.blowerHz) return null;
                    return Math.min((parseFloat(this.blowerHz) / this.machineData.max_blower_hz) * 100, 100);
                },

                capacityColor(pct) {
                    if (pct === null) return 'bg-gray-200 dark:bg-gray-600';
                    if (pct >= 90) return 'bg-red-500';
                    if (pct >= 70) return 'bg-yellow-500';
                    return 'bg-green-500';
                },

                // Calculated Results
                get calcOutput() {
                    if (!this.selectedProduct || !this.lineSpeed) return null;
                    const layer = this.selectedProduct.layer;
                    const density = this.selectedProduct.density;
                    const thickness = this.selectedProduct.thickness;
                    const width = this.selectedProduct.width;
                    const speed = parseFloat(this.lineSpeed);
                    if (!layer || !density || !thickness || !width || speed <= 0) return null;
                    return (layer * density * thickness * width * 60 * speed) / 1000000;
                },

                get calcYield() {
                    if (!this.calcOutput || !this.rpm || parseFloat(this.rpm) <= 0) return null;
                    return this.calcOutput / parseFloat(this.rpm);
                },

                get calcBUR() {
                    if (!this.selectedProduct) return null;
                    const width = this.selectedProduct.width;
                    const stabilizer = parseFloat(this.stabilizerSize) || 0;
                    const dieHead = this.machineData?.die_head_size || 0;
                    const effectiveSize = stabilizer > 0 ? stabilizer : dieHead;
                    if (effectiveSize <= 0 || !width) return null;
                    return (width / effectiveSize) * 0.6368;
                },

                get calcOutputPerShift() {
                    if (!this.calcOutput) return null;
                    return this.calcOutput * 12;
                },

                get targetOutputPerShift() {
                    return this.machineData?.target_output_per_shift ?? null;
                },

                get targetYield() {
                    return this.machineData?.target_yield ?? null;
                },

                get targetBUR() {
                    return this.selectedProduct?.target_bur_min ?? null;
                },

                targetStatus(actual, target, isMin = true) {
                    if (actual === null || target === null || target <= 0) return null;
                    return isMin ? actual >= target : actual <= target;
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

    <div class="max-w-5xl mx-auto px-4 py-6">

        <a href="{{ route('history') }}" class="inline-flex items-center gap-1 text-sm text-blue-600 dark:text-blue-400 hover:underline mb-4">
            ← Back to History
        </a>

        <div class="mb-6">
            <h1 class="text-lg font-semibold text-gray-800 dark:text-gray-100">Edit Parameter</h1>
            <p class="text-sm text-gray-400 dark:text-gray-500">Edit existing machine log</p>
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
            <form action="{{ route('parameter.update', $log) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="lg:grid lg:grid-cols-2 lg:gap-6 items-start">

                    {{-- LEFT COLUMN --}}
                    <div class="space-y-4">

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
                            options: {{ \Illuminate\Support\Js::from($machines->map(fn ($m) => ['id' => $m->id, 'label' => $m->machine_number])) }},
                            defaultId: {{ \Illuminate\Support\Js::from($log->machine_id) }},
                            defaultLabel: {{ \Illuminate\Support\Js::from($log->machine?->machine_number ?? 'Select machine...') }}
                        })"
                        class="relative mb-3">
                        <input type="hidden" name="machine_id" :value="selected.id ?? ''">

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
                            options: {{ \Illuminate\Support\Js::from($users->map(fn ($u) => ['id' => $u->id, 'label' => $u->name . ' (' . $u->operator_number . ')'])) }},
                            defaultId: {{ \Illuminate\Support\Js::from($log->operator_id) }},
                            defaultLabel: {{ \Illuminate\Support\Js::from($log->operator ? ($log->operator->name . ' (' . $log->operator->operator_number . ')') : 'Select operator...') }}
                        })"
                        class="relative mb-3">
                        <input type="hidden" name="operator_id" :value="selected.id ?? ''">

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
                        <option value="1" {{ $log->shift == 1 ? 'selected' : '' }}>Morning shift</option>
                        <option value="2" {{ $log->shift == 2 ? 'selected' : '' }}>Night shift</option>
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
                                <button type="button" @click="toggleRemark(remark)"
                                    :class="isRemarkSelected(remark)
                                        ? 'bg-blue-700 text-white border-blue-700 dark:bg-blue-600 dark:border-blue-600'
                                        : 'bg-white dark:bg-gray-700 text-gray-700 dark:text-gray-300 border-gray-200 dark:border-gray-600 hover:border-blue-400'"
                                    class="px-3 py-1.5 text-xs rounded-full border transition-colors duration-150 font-medium">
                                    <span x-text="remark"></span>
                                </button>
                            </template>
                        </div>

                        <textarea name="off_note" :value="offNoteValue" rows="3"
                            :required="!machineStatus"
                            @input="selectedRemarks = $event.target.value ? [$event.target.value] : []"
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
                            options: {{ \Illuminate\Support\Js::from($customers->map(fn ($c) => ['id' => $c->id, 'label' => $c->name])) }},
                            defaultId: {{ \Illuminate\Support\Js::from($log->product?->customer_id) }},
                            defaultLabel: {{ \Illuminate\Support\Js::from($log->product?->customer?->name ?? 'Select customer...') }}
                        })"
                        class="relative mb-3">
                        <input type="hidden" name="customer_id" :value="selected.id ?? ''">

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
                        <input type="hidden" name="product_id" :value="selectedProduct?.id ?? ''">

                        <button type="button" @click="productOpen = !productOpen" :disabled="!customerId || isLoadingProducts"
                            class="w-full flex items-center justify-between border border-gray-200 dark:border-gray-600
                                   rounded-xl px-3 py-2 bg-white dark:bg-gray-700 text-left
                                   text-gray-900 dark:text-white focus:outline-none focus:border-blue-500 disabled:opacity-50">
                            <span x-text="isLoadingProducts ? 'Loading...' : productLabel"
                                  :class="selectedProduct ? 'text-gray-900 dark:text-white' : 'text-gray-400 dark:text-gray-500'">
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
                                        :class="selectedProduct?.id === product.id ? 'bg-blue-50 dark:bg-blue-900/30 text-blue-700 dark:text-blue-300' : 'text-gray-900 dark:text-white hover:bg-gray-50 dark:hover:bg-gray-700'"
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

                    <div x-show="selectedProduct" x-transition class="mt-3">
                        <div class="grid grid-cols-4 gap-2 bg-gray-50 dark:bg-gray-700/50 rounded-xl p-3">
                            <div class="text-center">
                                <p class="text-xs text-gray-500 dark:text-gray-400">Layers</p>
                                <p class="text-sm font-semibold text-gray-800 dark:text-white"
                                   x-text="selectedProduct?.layer ?? '—'"></p>
                            </div>
                            <div class="text-center">
                                <p class="text-xs text-gray-500 dark:text-gray-400">Density</p>
                                <p class="text-sm font-semibold text-gray-800 dark:text-white"
                                   x-text="selectedProduct?.density ?? '—'"></p>
                            </div>
                            <div class="text-center">
                                <p class="text-xs text-gray-500 dark:text-gray-400">Thickness</p>
                                <p class="text-sm font-semibold text-gray-800 dark:text-white"
                                   x-text="selectedProduct ? selectedProduct.thickness + ' µm' : '—'"></p>
                            </div>
                            <div class="text-center">
                                <p class="text-xs text-gray-500 dark:text-gray-400">Width</p>
                                <p class="text-sm font-semibold text-gray-800 dark:text-white"
                                   x-text="selectedProduct ? selectedProduct.width + ' mm' : '—'"></p>
                            </div>
                        </div>
                    </div>
                </div>

                    </div>

                    {{-- RIGHT COLUMN --}}
                    <div class="space-y-4 mt-4 lg:mt-0">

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
                                min="0" step="any"
                                class="w-full border border-gray-200 dark:border-gray-600 rounded-xl px-3 py-2 mt-1
                                       bg-white dark:bg-gray-700 text-gray-900 dark:text-white
                                       focus:border-blue-500 focus:ring-1 focus:ring-blue-500 outline-none transition-colors">
                            <template x-if="rpmCapacity !== null">
                                <div class="mt-1">
                                    <div class="flex justify-between text-xs text-gray-400 dark:text-gray-500 mb-1">
                                        <span>RPM capacity</span>
                                        <span x-text="rpmCapacity.toFixed(1) + '%'"
                                              :class="rpmCapacity >= 90 ? 'text-red-500' : rpmCapacity >= 70 ? 'text-yellow-500' : 'text-green-600'">
                                        </span>
                                    </div>
                                    <div class="h-1.5 bg-gray-200 dark:bg-gray-600 rounded-full overflow-hidden">
                                        <div class="h-full rounded-full transition-all duration-300"
                                             :class="capacityColor(rpmCapacity)"
                                             :style="'width: ' + rpmCapacity + '%'">
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>
                        <div>
                            <label class="text-sm text-gray-600 dark:text-gray-400">Line speed (m/min)</label>
                            <input type="number" name="line_speed" x-model="lineSpeed" placeholder="0.0"
                                min="0" step="any"
                                class="w-full border border-gray-200 dark:border-gray-600 rounded-xl px-3 py-2 mt-1
                                       bg-white dark:bg-gray-700 text-gray-900 dark:text-white
                                       focus:border-blue-500 focus:ring-1 focus:ring-blue-500 outline-none transition-colors">
                            <template x-if="speedCapacity !== null">
                                <div class="mt-1">
                                    <div class="flex justify-between text-xs text-gray-400 dark:text-gray-500 mb-1">
                                        <span>Speed capacity</span>
                                        <span x-text="speedCapacity.toFixed(1) + '%'"
                                              :class="speedCapacity >= 90 ? 'text-red-500' : speedCapacity >= 70 ? 'text-yellow-500' : 'text-green-600'">
                                        </span>
                                    </div>
                                    <div class="h-1.5 bg-gray-200 dark:bg-gray-600 rounded-full overflow-hidden">
                                        <div class="h-full rounded-full transition-all duration-300"
                                             :class="capacityColor(speedCapacity)"
                                             :style="'width: ' + speedCapacity + '%'">
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>
                        <div>
                            <label class="text-sm text-gray-600 dark:text-gray-400">Blower (Hz)</label>
                            <input type="number" name="blower_hz" x-model="blowerHz" placeholder="0.0"
                                min="0" step="any"
                                class="w-full border border-gray-200 dark:border-gray-600 rounded-xl px-3 py-2 mt-1
                                       bg-white dark:bg-gray-700 text-gray-900 dark:text-white
                                       focus:border-blue-500 focus:ring-1 focus:ring-blue-500 outline-none transition-colors">
                            <template x-if="blowerCapacity !== null">
                                <div class="mt-1">
                                    <div class="flex justify-between text-xs text-gray-400 dark:text-gray-500 mb-1">
                                        <span>Blower capacity</span>
                                        <span x-text="blowerCapacity.toFixed(1) + '%'"
                                              :class="blowerCapacity >= 90 ? 'text-red-500' : blowerCapacity >= 70 ? 'text-yellow-500' : 'text-green-600'">
                                        </span>
                                    </div>
                                    <div class="h-1.5 bg-gray-200 dark:bg-gray-600 rounded-full overflow-hidden">
                                        <div class="h-full rounded-full transition-all duration-300"
                                             :class="capacityColor(blowerCapacity)"
                                             :style="'width: ' + blowerCapacity + '%'">
                                        </div>
                                    </div>
                                </div>
                            </template>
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

                    <input type="hidden" name="output_kg_hr" :value="calcOutput ? calcOutput.toFixed(3) : ''">
                    <input type="hidden" name="yield_value" :value="calcYield ? calcYield.toFixed(3) : ''">
                    <input type="hidden" name="bur_value" :value="calcBUR ? calcBUR.toFixed(3) : ''">
                </div>

                {{-- SECTION 6: Calculated Results --}}
                <div x-show="machineStatus && machineData" x-transition
                     class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 p-4 mb-4">

                    <div class="flex items-center gap-2 mb-4">
                        <svg class="w-5 h-5 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                        </svg>
                        <h2 class="font-semibold text-gray-800 dark:text-white">Calculated Results</h2>
                    </div>

                    <div class="grid grid-cols-3 gap-3 mb-4">
                        <div class="bg-gray-50 dark:bg-gray-700/50 rounded-xl p-3 text-center">
                            <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Output</p>
                            <p class="text-lg font-bold text-blue-600 dark:text-blue-400"
                               x-text="calcOutput !== null ? calcOutput.toFixed(2) : '—'"></p>
                            <p class="text-xs text-gray-400">Kg/Hr</p>
                        </div>
                        <div class="bg-gray-50 dark:bg-gray-700/50 rounded-xl p-3 text-center">
                            <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">Yield</p>
                            <p class="text-lg font-bold text-blue-600 dark:text-blue-400"
                               x-text="calcYield !== null ? calcYield.toFixed(3) : '—'"></p>
                        </div>
                        <div class="bg-gray-50 dark:bg-gray-700/50 rounded-xl p-3 text-center">
                            <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">BUR</p>
                            <p class="text-lg font-bold text-blue-600 dark:text-blue-400"
                               x-text="calcBUR !== null ? calcBUR.toFixed(3) : '—'"></p>
                        </div>
                    </div>

                    <div class="space-y-2">
                        <template x-if="targetOutputPerShift !== null || calcOutputPerShift !== null">
                            <div class="flex items-center justify-between py-2 border-b border-gray-100 dark:border-gray-700">
                                <span class="text-sm text-gray-600 dark:text-gray-400">Output/Shift</span>
                                <div class="flex items-center gap-2">
                                    <span class="text-sm font-semibold text-gray-800 dark:text-white"
                                          x-text="calcOutputPerShift !== null ? calcOutputPerShift.toFixed(1) + ' kg' : '—'"></span>
                                    <template x-if="targetOutputPerShift">
                                        <span class="text-xs text-gray-400">
                                            ≥ <span x-text="targetOutputPerShift + ' kg'"></span>
                                        </span>
                                    </template>
                                    <template x-if="targetStatus(calcOutputPerShift, targetOutputPerShift) !== null">
                                        <span :class="targetStatus(calcOutputPerShift, targetOutputPerShift)
                                                ? 'bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-400'
                                                : 'bg-red-100 text-red-600 dark:bg-red-900/40 dark:text-red-400'"
                                              class="text-xs font-medium px-2 py-0.5 rounded-full"
                                              x-text="targetStatus(calcOutputPerShift, targetOutputPerShift) ? 'OK' : 'Low'">
                                        </span>
                                    </template>
                                </div>
                            </div>
                        </template>

                        <template x-if="targetYield !== null || calcYield !== null">
                            <div class="flex items-center justify-between py-2 border-b border-gray-100 dark:border-gray-700">
                                <span class="text-sm text-gray-600 dark:text-gray-400">Yield</span>
                                <div class="flex items-center gap-2">
                                    <span class="text-sm font-semibold text-gray-800 dark:text-white"
                                          x-text="calcYield !== null ? calcYield.toFixed(3) : '—'"></span>
                                    <template x-if="targetYield">
                                        <span class="text-xs text-gray-400">≥ <span x-text="targetYield"></span></span>
                                    </template>
                                    <template x-if="targetStatus(calcYield, targetYield) !== null">
                                        <span :class="targetStatus(calcYield, targetYield)
                                                ? 'bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-400'
                                                : 'bg-red-100 text-red-600 dark:bg-red-900/40 dark:text-red-400'"
                                              class="text-xs font-medium px-2 py-0.5 rounded-full"
                                              x-text="targetStatus(calcYield, targetYield) ? 'OK' : 'Low'">
                                        </span>
                                    </template>
                                </div>
                            </div>
                        </template>

                        <template x-if="targetBUR !== null || calcBUR !== null">
                            <div class="flex items-center justify-between py-2">
                                <span class="text-sm text-gray-600 dark:text-gray-400">BUR</span>
                                <div class="flex items-center gap-2">
                                    <span class="text-sm font-semibold text-gray-800 dark:text-white"
                                          x-text="calcBUR !== null ? calcBUR.toFixed(3) : '—'"></span>
                                    <template x-if="targetBUR">
                                        <span class="text-xs text-gray-400">≥ <span x-text="targetBUR"></span></span>
                                    </template>
                                    <template x-if="targetStatus(calcBUR, targetBUR) !== null">
                                        <span :class="targetStatus(calcBUR, targetBUR)
                                                ? 'bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-400'
                                                : 'bg-red-100 text-red-600 dark:bg-red-900/40 dark:text-red-400'"
                                              class="text-xs font-medium px-2 py-0.5 rounded-full"
                                              x-text="targetStatus(calcBUR, targetBUR) ? 'OK' : 'Low'">
                                        </span>
                                    </template>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                    </div>

                </div>

                <div class="mt-6">
                    <button type="submit"
                        class="w-full bg-blue-700 hover:bg-blue-800 text-white font-semibold py-3 px-6
                               rounded-2xl transition-colors duration-200
                               dark:bg-blue-600 dark:hover:bg-blue-700">
                        Update Parameter
                    </button>
                </div>
            </form>
        </div>
    </div>

@endsection
