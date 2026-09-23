@extends('layouts.app')

@section('title', 'History')

@section('content')

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('historyTable', () => ({
                cols: {
                    machine:   { label: 'Machine',    visible: true },
                    operator:  { label: 'Operator',   visible: true },
                    shift:     { label: 'Shift',      visible: true },
                    status:    { label: 'Status',     visible: true },
                    customer:  { label: 'Customer',   visible: true },
                    product:   { label: 'Product',    visible: true },
                    rpm:       { label: 'RPM',        visible: true },
                    speed:     { label: 'Speed',      visible: true },
                    blower:    { label: 'Blower',     visible: true },
                    output:    { label: 'Output',     visible: true },
                    yield:     { label: 'Yield',      visible: true },
                    bur:       { label: 'BUR',        visible: true },
                    heater:    { label: 'Heater',     visible: false },
                    target:    { label: 'Target',     visible: true },
                    logged_at: { label: 'Logged at',  visible: true },
                },
                showToggle: false,
            }));
        });
    </script>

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

    {{-- ── Filter panel ────────────────────────────────────────────────────────── --}}
    <div
        x-data="{ dateFrom: '{{ $filters['date_from'] }}' }"
        class="rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 shadow-sm p-5 mb-6"
    >
        <form method="GET" action="{{ route('history') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">

            <div>
                <label for="date_from" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                    From
                </label>
                <input
                    type="date"
                    id="date_from"
                    name="date_from"
                    x-model="dateFrom"
                    value="{{ $filters['date_from'] }}"
                    class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100
                           shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm"
                >
            </div>

            <div>
                <label for="date_to" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                    To
                </label>
                <input
                    type="date"
                    id="date_to"
                    name="date_to"
                    :min="dateFrom"
                    value="{{ $filters['date_to'] }}"
                    class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100
                           shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm"
                >
            </div>

            <div>
                <label for="machine_id" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                    Machine
                </label>
                <select
                    id="machine_id"
                    name="machine_id"
                    class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100
                           shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm"
                >
                    <option value="">All machines</option>
                    @foreach ($machines as $machine)
                        <option value="{{ $machine->id }}" {{ (string) $filters['machine_id'] === (string) $machine->id ? 'selected' : '' }}>
                            {{ $machine->machine_number }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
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
                        <option value="{{ $customer->id }}" {{ (string) $filters['customer_id'] === (string) $customer->id ? 'selected' : '' }}>
                            {{ $customer->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="shift" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                    Shift
                </label>
                <select
                    id="shift"
                    name="shift"
                    class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100
                           shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm"
                >
                    <option value="">All shifts</option>
                    <option value="1" {{ (string) $filters['shift'] === '1' ? 'selected' : '' }}>Morning shift</option>
                    <option value="2" {{ (string) $filters['shift'] === '2' ? 'selected' : '' }}>Night shift</option>
                </select>
            </div>

            <div class="lg:col-span-5 flex items-center gap-3 pt-1">
                <button
                    type="submit"
                    class="inline-flex items-center px-4 py-2 rounded-md text-sm font-medium text-white
                           bg-primary-700 hover:bg-primary-800 dark:bg-primary-600 dark:hover:bg-primary-700
                           focus:outline-none focus:ring-2 focus:ring-primary-500 transition-colors"
                >
                    Apply
                </button>
                <a
                    href="{{ route('history') }}"
                    class="inline-flex items-center px-4 py-2 rounded-md text-sm font-medium
                           text-gray-700 dark:text-gray-300
                           hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors"
                >
                    Reset
                </a>

                <span class="flex-1"></span>

                @if (request()->filled('date_from') && request()->filled('date_to'))
                    <a
                        href="{{ route('history.export.pdf', request()->query()) }}"
                        class="inline-flex items-center px-3 py-1.5 rounded-md text-xs font-medium
                               border border-gray-300 dark:border-gray-600
                               text-gray-700 dark:text-gray-300
                               hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors"
                    >
                        Export PDF
                    </a>
                    <a
                        href="{{ route('history.export.excel', request()->query()) }}"
                        class="inline-flex items-center px-3 py-1.5 rounded-md text-xs font-medium
                               border border-gray-300 dark:border-gray-600
                               text-gray-700 dark:text-gray-300
                               hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors"
                    >
                        Export Excel
                    </a>
                @else
                    <span class="text-xs text-amber-600 dark:text-amber-400">
                        Select a date range to export
                    </span>
                @endif
            </div>

        </form>
    </div>

    {{-- ── Log table ───────────────────────────────────────────────────────────── --}}
    <div x-data="historyTable">

        <div class="flex items-center justify-between mb-3">
            <p class="text-sm text-gray-500 dark:text-gray-400">
                @if ($logs->total() > 0)
                    Showing {{ $logs->firstItem() }}–{{ $logs->lastItem() }} of {{ $logs->total() }} records
                @else
                    Showing 0 of 0 records
                @endif
            </p>
            <button @click="showToggle = !showToggle" type="button"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-medium
                       border border-gray-200 dark:border-gray-600 rounded-lg
                       bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300
                       hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M3 4h13M3 8h9m-9 4h6m4 0l4-4m0 0l4 4m-4-4v12"/>
                </svg>
                Columns
            </button>
        </div>

        <div x-show="showToggle" x-transition @click.outside="showToggle = false"
             class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700
                    rounded-xl p-3 mb-3 shadow-lg">
            <p class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide mb-2">
                Show / Hide Columns
            </p>
            <div class="flex flex-wrap gap-2">
                <template x-for="(col, key) in cols" :key="key">
                    <label class="inline-flex items-center gap-1.5 cursor-pointer">
                        <input type="checkbox" x-model="col.visible"
                               class="rounded border-gray-300 text-blue-600
                                      focus:ring-blue-500 dark:border-gray-600
                                      dark:bg-gray-700">
                        <span class="text-xs text-gray-700 dark:text-gray-300"
                              x-text="col.label"></span>
                    </label>
                </template>
            </div>
        </div>

        <div class="overflow-x-auto rounded-xl border border-gray-200 dark:border-gray-700">
            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-sm">
                <thead class="bg-gray-50 dark:bg-gray-800">
                    <tr>
                        <th x-show="cols.machine.visible"
                            class="px-3 py-2.5 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider whitespace-nowrap">
                            Machine
                        </th>
                        <th x-show="cols.operator.visible"
                            class="px-3 py-2.5 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider whitespace-nowrap">
                            Operator
                        </th>
                        <th x-show="cols.shift.visible"
                            class="px-3 py-2.5 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider whitespace-nowrap">
                            Shift
                        </th>
                        <th x-show="cols.status.visible"
                            class="px-3 py-2.5 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider whitespace-nowrap">
                            Status
                        </th>
                        <th x-show="cols.customer.visible"
                            class="px-3 py-2.5 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider whitespace-nowrap">
                            Customer
                        </th>
                        <th x-show="cols.product.visible"
                            class="px-3 py-2.5 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider whitespace-nowrap">
                            Product
                        </th>
                        <th x-show="cols.rpm.visible"
                            class="px-3 py-2.5 text-right text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider whitespace-nowrap">
                            RPM
                        </th>
                        <th x-show="cols.speed.visible"
                            class="px-3 py-2.5 text-right text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider whitespace-nowrap">
                            Speed
                        </th>
                        <th x-show="cols.blower.visible"
                            class="px-3 py-2.5 text-right text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider whitespace-nowrap">
                            Blower
                        </th>
                        <th x-show="cols.output.visible"
                            class="px-3 py-2.5 text-right text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider whitespace-nowrap">
                            Output (kg/hr)
                        </th>
                        <th x-show="cols.yield.visible"
                            class="px-3 py-2.5 text-right text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider whitespace-nowrap">
                            Yield
                        </th>
                        <th x-show="cols.bur.visible"
                            class="px-3 py-2.5 text-right text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider whitespace-nowrap">
                            BUR
                        </th>
                        <th x-show="cols.heater.visible"
                            class="px-3 py-2.5 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider whitespace-nowrap">
                            Heater
                        </th>
                        <th x-show="cols.target.visible"
                            class="px-3 py-2.5 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider whitespace-nowrap">
                            Target
                        </th>
                        <th x-show="cols.logged_at.visible"
                            class="px-3 py-2.5 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider whitespace-nowrap">
                            Logged at
                        </th>
                        <th class="px-3 py-2.5"></th>
                    </tr>
                </thead>
                <tbody class="bg-white dark:bg-gray-900 divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($logs as $log)
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors">

                        <td x-show="cols.machine.visible"
                            class="px-3 py-2.5 font-semibold text-gray-900 dark:text-white whitespace-nowrap">
                            {{ $log->machine?->machine_number ?? '—' }}
                        </td>

                        <td x-show="cols.operator.visible"
                            class="px-3 py-2.5 text-gray-700 dark:text-gray-300 whitespace-nowrap">
                            {{ $log->operator?->name ?? '—' }}
                        </td>

                        <td x-show="cols.shift.visible"
                            class="px-3 py-2.5 text-gray-600 dark:text-gray-400 whitespace-nowrap text-xs">
                            {{ $log->shift == 1 ? 'Morning' : 'Night' }}
                        </td>

                        <td x-show="cols.status.visible"
                            class="px-3 py-2.5 whitespace-nowrap">
                            @if($log->machine_status)
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-400">
                                    ONLINE
                                </span>
                            @else
                                <div>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-red-100 text-red-600 dark:bg-red-900/40 dark:text-red-400">
                                        OFFLINE
                                    </span>
                                    @if($log->off_note)
                                        <p class="text-xs text-gray-400 mt-0.5 max-w-24 truncate" title="{{ $log->off_note }}">
                                            {{ $log->off_note }}
                                        </p>
                                    @endif
                                </div>
                            @endif
                        </td>

                        <td x-show="cols.customer.visible"
                            class="px-3 py-2.5 text-gray-700 dark:text-gray-300 whitespace-nowrap text-xs">
                            {{ $log->customer?->name ?? '—' }}
                        </td>

                        <td x-show="cols.product.visible"
                            class="px-3 py-2.5 whitespace-nowrap">
                            @if($log->product)
                                <p class="text-xs font-medium text-gray-800 dark:text-white">{{ $log->product->item_name }}</p>
                                <p class="text-xs text-gray-400 mb-0.5">Rev. {{ $log->product->revision }}</p>
                                <div class="grid grid-cols-2 gap-x-2 gap-y-0">
                                    <p class="text-xs text-gray-400">L: <span class="text-gray-600 dark:text-gray-300">{{ $log->product->layer }}</span></p>
                                    <p class="text-xs text-gray-400">D: <span class="text-gray-600 dark:text-gray-300">{{ $log->product->density }}</span></p>
                                    <p class="text-xs text-gray-400">T: <span class="text-gray-600 dark:text-gray-300">{{ $log->product->thickness }}µm</span></p>
                                    <p class="text-xs text-gray-400">W: <span class="text-gray-600 dark:text-gray-300">{{ $log->product->width }}mm</span></p>
                                </div>
                            @else
                                <span class="text-gray-400">—</span>
                            @endif
                        </td>

                        <td x-show="cols.rpm.visible"
                            class="px-3 py-2.5 text-right whitespace-nowrap">
                            @if($log->rpm)
                                <p class="text-xs font-medium text-gray-800 dark:text-white">{{ number_format($log->rpm, 1) }}</p>
                                @if($log->machine && $log->machine->max_rpm > 0)
                                    <p class="text-xs text-gray-400">{{ number_format(($log->rpm / $log->machine->max_rpm) * 100, 1) }}%</p>
                                @endif
                            @else
                                <span class="text-gray-400">—</span>
                            @endif
                        </td>

                        <td x-show="cols.speed.visible"
                            class="px-3 py-2.5 text-right whitespace-nowrap">
                            @if($log->line_speed)
                                <p class="text-xs font-medium text-gray-800 dark:text-white">{{ number_format($log->line_speed, 1) }}</p>
                                @if($log->machine && $log->machine->max_line_speed > 0)
                                    <p class="text-xs text-gray-400">{{ number_format(($log->line_speed / $log->machine->max_line_speed) * 100, 1) }}%</p>
                                @endif
                            @else
                                <span class="text-gray-400">—</span>
                            @endif
                        </td>

                        <td x-show="cols.blower.visible"
                            class="px-3 py-2.5 text-right whitespace-nowrap">
                            @if($log->blower_hz)
                                <p class="text-xs font-medium text-gray-800 dark:text-white">{{ number_format($log->blower_hz, 1) }}</p>
                                @if($log->machine && $log->machine->max_blower_hz > 0)
                                    <p class="text-xs text-gray-400">{{ number_format(($log->blower_hz / $log->machine->max_blower_hz) * 100, 1) }}%</p>
                                @endif
                            @else
                                <span class="text-gray-400">—</span>
                            @endif
                        </td>

                        <td x-show="cols.output.visible"
                            class="px-3 py-2.5 text-right whitespace-nowrap">
                            <span class="text-xs font-medium text-gray-800 dark:text-white">
                                {{ $log->output_kg_hr ? number_format($log->output_kg_hr, 2) : '—' }}
                            </span>
                        </td>

                        <td x-show="cols.yield.visible"
                            class="px-3 py-2.5 text-right whitespace-nowrap">
                            <span class="text-xs font-medium text-gray-800 dark:text-white">
                                {{ $log->yield_value ? number_format($log->yield_value, 3) : '—' }}
                            </span>
                        </td>

                        <td x-show="cols.bur.visible"
                            class="px-3 py-2.5 text-right whitespace-nowrap">
                            <span class="text-xs font-medium text-gray-800 dark:text-white">
                                {{ $log->bur_value ? number_format($log->bur_value, 3) : '—' }}
                            </span>
                        </td>

                        <td x-show="cols.heater.visible"
                            class="px-3 py-2.5 whitespace-nowrap">
                            @if($log->heaterValues->count() > 0)
                                <div class="flex flex-wrap gap-x-2 gap-y-0.5 max-w-48">
                                    @foreach($log->heaterValues as $hv)
                                        <span class="text-xs text-gray-600 dark:text-gray-300 whitespace-nowrap">
                                            <span class="text-gray-400">{{ $hv->heaterConfig->zone_name }}</span>:{{ $hv->temperature_celsius }}°
                                        </span>
                                    @endforeach
                                </div>
                            @else
                                <span class="text-gray-400">—</span>
                            @endif
                        </td>

                        <td x-show="cols.target.visible"
                            class="px-3 py-2.5 whitespace-nowrap">
                            @if($log->machine_status)
                                <div class="flex flex-col gap-0.5">
                                    @php
                                        $outputShift = $log->output_kg_hr ? $log->output_kg_hr * 12 : null;
                                        $outputOk = $outputShift && $log->machine?->target_output_per_shift
                                            && $outputShift >= $log->machine->target_output_per_shift;
                                        $yieldOk = $log->yield_value && $log->machine?->target_yield
                                            && $log->yield_value >= $log->machine->target_yield;
                                        $burOk = $log->bur_value && $log->product?->target_bur_min
                                            && $log->bur_value >= $log->product->target_bur_min;
                                    @endphp

                                    @if($log->machine?->target_output_per_shift)
                                        <div class="flex items-center gap-1 text-xs">
                                            <span class="text-gray-400 w-10">Output</span>
                                            <span class="text-gray-700 dark:text-gray-300">
                                                {{ $outputShift ? number_format($outputShift, 1) : '—' }}
                                                <span class="text-gray-400">≥{{ $log->machine->target_output_per_shift }}</span>
                                            </span>
                                            <span class="px-1 py-0.5 rounded text-xs font-medium
                                                {{ $outputOk ? 'bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-400' : 'bg-red-100 text-red-600 dark:bg-red-900/40 dark:text-red-400' }}">
                                                {{ $outputOk ? 'OK' : 'Low' }}
                                            </span>
                                        </div>
                                    @endif

                                    @if($log->machine?->target_yield)
                                        <div class="flex items-center gap-1 text-xs">
                                            <span class="text-gray-400 w-10">Yield</span>
                                            <span class="text-gray-700 dark:text-gray-300">
                                                {{ $log->yield_value ? number_format($log->yield_value, 3) : '—' }}
                                                <span class="text-gray-400">≥{{ $log->machine->target_yield }}</span>
                                            </span>
                                            <span class="px-1 py-0.5 rounded text-xs font-medium
                                                {{ $yieldOk ? 'bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-400' : 'bg-red-100 text-red-600 dark:bg-red-900/40 dark:text-red-400' }}">
                                                {{ $yieldOk ? 'OK' : 'Low' }}
                                            </span>
                                        </div>
                                    @endif

                                    @if($log->product?->target_bur_min)
                                        <div class="flex items-center gap-1 text-xs">
                                            <span class="text-gray-400 w-10">BUR</span>
                                            <span class="text-gray-700 dark:text-gray-300">
                                                {{ $log->bur_value ? number_format($log->bur_value, 3) : '—' }}
                                                <span class="text-gray-400">≥{{ $log->product->target_bur_min }}</span>
                                            </span>
                                            <span class="px-1 py-0.5 rounded text-xs font-medium
                                                {{ $burOk ? 'bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-400' : 'bg-red-100 text-red-600 dark:bg-red-900/40 dark:text-red-400' }}">
                                                {{ $burOk ? 'OK' : 'Low' }}
                                            </span>
                                        </div>
                                    @endif
                                </div>
                            @else
                                <span class="text-gray-400 text-xs">—</span>
                            @endif
                        </td>

                        <td x-show="cols.logged_at.visible"
                            class="px-3 py-2.5 text-xs text-gray-500 dark:text-gray-400 whitespace-nowrap">
                            {{ $log->logged_at?->format('d M Y H:i') }}
                        </td>

                        <td class="px-3 py-2.5 whitespace-nowrap">
                            <a href="{{ route('parameter.edit', $log) }}"
                               class="inline-flex items-center gap-1 px-2 py-1 text-xs font-medium
                                      text-blue-700 dark:text-blue-400 hover:bg-blue-50
                                      dark:hover:bg-blue-900/30 rounded-lg transition-colors">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                          d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                </svg>
                                Edit
                            </a>
                        </td>

                    </tr>
                    @empty
                    <tr>
                        <td colspan="16" class="px-4 py-8 text-center text-gray-400 dark:text-gray-500">
                            No records found for the selected period
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- ── Pagination ──────────────────────────────────────────────────────── --}}
        <div class="mt-4">
            {{ $logs->withQueryString()->links() }}
        </div>

    </div>

@endsection
