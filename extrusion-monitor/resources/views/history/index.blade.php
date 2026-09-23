@extends('layouts.app')

@section('title', 'History')

@section('content')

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

    {{-- ── Summary line ────────────────────────────────────────────────────────── --}}
    <p class="text-sm text-gray-500 dark:text-gray-400 mb-3">
        @if ($logs->total() > 0)
            Showing {{ $logs->firstItem() }}–{{ $logs->lastItem() }} of {{ $logs->total() }} records
        @else
            Showing 0 of 0 records
        @endif
    </p>

    {{-- ── Log table ───────────────────────────────────────────────────────────── --}}
    <div x-data="{ expandedRow: null }" class="rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-max divide-y divide-gray-200 dark:divide-gray-700">
                <thead class="bg-gray-50 dark:bg-gray-900/40">
                    <tr>
                        <th class="px-3 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide"></th>
                        <th class="px-3 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Machine</th>
                        <th class="px-3 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Operator</th>
                        <th class="px-3 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Customer</th>
                        <th class="px-3 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Product</th>
                        <th class="px-3 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Rev.</th>
                        <th class="px-3 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Shift</th>
                        <th class="px-3 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Status</th>
                        <th class="px-3 py-3 text-right text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">RPM</th>
                        <th class="px-3 py-3 text-right text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Speed</th>
                        <th class="px-3 py-3 text-right text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Blower</th>
                        <th class="px-3 py-3 text-right text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Output (Kg/Hr)</th>
                        <th class="px-3 py-3 text-right text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Yield</th>
                        <th class="px-3 py-3 text-right text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">BUR</th>
                        <th class="px-3 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Logged at</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse ($logs as $log)
                        @php
                            $rpmPct = ($log->rpm !== null && $log->snapshot_max_rpm > 0)
                                ? ($log->rpm / $log->snapshot_max_rpm) * 100 : null;
                            $speedPct = ($log->line_speed !== null && $log->snapshot_max_speed > 0)
                                ? ($log->line_speed / $log->snapshot_max_speed) * 100 : null;
                            $blowerPct = ($log->blower_hz !== null && $log->snapshot_max_blower > 0)
                                ? ($log->blower_hz / $log->snapshot_max_blower) * 100 : null;
                            $offNoteShort = $log->off_note && mb_strlen($log->off_note) > 40
                                ? mb_substr($log->off_note, 0, 40) . '...'
                                : $log->off_note;
                        @endphp
                        <tr
                            @click="expandedRow = (expandedRow === {{ $log->id }}) ? null : {{ $log->id }}"
                            class="cursor-pointer hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors"
                        >
                            <td class="px-3 py-3">
                                <svg class="w-4 h-4 text-gray-400 transition-transform"
                                     :class="expandedRow === {{ $log->id }} ? 'rotate-180' : ''"
                                     fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                </svg>
                            </td>
                            <td class="px-3 py-3 text-sm font-medium text-gray-900 dark:text-gray-100 whitespace-nowrap">
                                {{ $log->machine?->machine_number ?? '—' }}
                            </td>
                            <td class="px-3 py-3 text-sm text-gray-900 dark:text-gray-100 whitespace-nowrap">
                                {{ $log->operator?->name ?? '—' }}
                            </td>
                            <td class="px-3 py-3 text-sm text-gray-900 dark:text-gray-100 whitespace-nowrap">
                                {{ $log->customer?->name ?? '—' }}
                            </td>
                            <td class="px-3 py-3 text-sm text-gray-900 dark:text-gray-100 whitespace-nowrap">
                                {{ $log->product?->item_name ?? '—' }}
                            </td>
                            <td class="px-3 py-3 text-sm text-gray-500 dark:text-gray-400 whitespace-nowrap">
                                {{ $log->product?->revision ?? '—' }}
                            </td>
                            <td class="px-3 py-3 text-sm text-gray-900 dark:text-gray-100 whitespace-nowrap">
                                {{ $log->shift === 1 ? 'Morning shift' : 'Night shift' }}
                            </td>
                            <td class="px-3 py-3 whitespace-nowrap">
                                @if ($log->machine_status)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold
                                                 bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-400">
                                        ONLINE
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold
                                                 bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-400">
                                        OFFLINE
                                    </span>
                                    @if ($offNoteShort)
                                        <div
                                            class="mt-1 text-xs italic text-gray-500 dark:text-gray-400 max-w-[180px] truncate"
                                            title="{{ $log->off_note }}"
                                        >
                                            {{ $offNoteShort }}
                                        </div>
                                    @endif
                                @endif
                            </td>
                            <td class="px-3 py-3 text-sm text-right whitespace-nowrap">
                                @if ($log->rpm !== null)
                                    <div class="text-gray-900 dark:text-gray-100">{{ number_format($log->rpm, 1) }}</div>
                                    @if ($rpmPct !== null)
                                        <div class="text-xs text-gray-500 dark:text-gray-400">{{ number_format($rpmPct, 1) }}%</div>
                                    @endif
                                @else
                                    <span class="text-gray-500 dark:text-gray-400">—</span>
                                @endif
                            </td>
                            <td class="px-3 py-3 text-sm text-right whitespace-nowrap">
                                @if ($log->line_speed !== null)
                                    <div class="text-gray-900 dark:text-gray-100">{{ number_format($log->line_speed, 1) }}</div>
                                    @if ($speedPct !== null)
                                        <div class="text-xs text-gray-500 dark:text-gray-400">{{ number_format($speedPct, 1) }}%</div>
                                    @endif
                                @else
                                    <span class="text-gray-500 dark:text-gray-400">—</span>
                                @endif
                            </td>
                            <td class="px-3 py-3 text-sm text-right whitespace-nowrap">
                                @if ($log->blower_hz !== null)
                                    <div class="text-gray-900 dark:text-gray-100">{{ number_format($log->blower_hz, 1) }}</div>
                                    @if ($blowerPct !== null)
                                        <div class="text-xs text-gray-500 dark:text-gray-400">{{ number_format($blowerPct, 1) }}%</div>
                                    @endif
                                @else
                                    <span class="text-gray-500 dark:text-gray-400">—</span>
                                @endif
                            </td>
                            <td class="px-3 py-3 text-sm text-right text-gray-900 dark:text-gray-100 whitespace-nowrap">
                                {{ $log->output_kg_hr !== null ? number_format($log->output_kg_hr, 2) . ' kg/hr' : '—' }}
                            </td>
                            <td class="px-3 py-3 text-sm text-right text-gray-900 dark:text-gray-100 whitespace-nowrap">
                                {{ $log->yield_value !== null ? number_format($log->yield_value, 3) : '—' }}
                            </td>
                            <td class="px-3 py-3 text-sm text-right text-gray-900 dark:text-gray-100 whitespace-nowrap">
                                {{ $log->bur_value !== null ? number_format($log->bur_value, 3) : '—' }}
                            </td>
                            <td class="px-3 py-3 text-sm text-gray-900 dark:text-gray-100 whitespace-nowrap">
                                {{ $log->logged_at?->format('d M Y H:i') }}
                            </td>
                        </tr>
                        <tr x-show="expandedRow === {{ $log->id }}"
                            x-transition:enter="transition ease-out duration-150"
                            x-transition:enter-start="opacity-0"
                            x-transition:enter-end="opacity-100"
                            class="bg-blue-50/30 dark:bg-blue-950/20">
                            <td colspan="15" class="px-4 py-4">

                                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">

                                    {{-- PRODUCT DETAIL --}}
                                    @if($log->product)
                                    <div class="bg-white dark:bg-gray-800 rounded-xl p-3 border border-gray-100 dark:border-gray-700">
                                        <p class="text-xs font-semibold text-blue-600 dark:text-blue-400 uppercase tracking-wider mb-2">
                                            Product Detail
                                        </p>
                                        <div class="grid grid-cols-2 gap-2 text-sm">
                                            <div>
                                                <p class="text-xs text-gray-400">Layers</p>
                                                <p class="font-medium dark:text-white">{{ $log->product->layer }}</p>
                                            </div>
                                            <div>
                                                <p class="text-xs text-gray-400">Density</p>
                                                <p class="font-medium dark:text-white">{{ $log->product->density }}</p>
                                            </div>
                                            <div>
                                                <p class="text-xs text-gray-400">Thickness</p>
                                                <p class="font-medium dark:text-white">{{ $log->product->thickness }} µm</p>
                                            </div>
                                            <div>
                                                <p class="text-xs text-gray-400">Width</p>
                                                <p class="font-medium dark:text-white">{{ $log->product->width }} mm</p>
                                            </div>
                                            <div>
                                                <p class="text-xs text-gray-400">Revision</p>
                                                <p class="font-medium dark:text-white">{{ $log->product->revision }}</p>
                                            </div>
                                            <div>
                                                <p class="text-xs text-gray-400">Plastic type</p>
                                                <p class="font-medium dark:text-white">{{ $log->product->plastic_type }}</p>
                                            </div>
                                        </div>
                                    </div>
                                    @endif

                                    {{-- TARGET PRODUCTION --}}
                                    <div class="bg-white dark:bg-gray-800 rounded-xl p-3 border border-gray-100 dark:border-gray-700">
                                        <p class="text-xs font-semibold text-blue-600 dark:text-blue-400 uppercase tracking-wider mb-2">
                                            Target Production
                                        </p>
                                        <div class="space-y-2 text-sm">
                                            {{-- Output/Shift --}}
                                            <div class="flex justify-between items-center">
                                                <span class="text-gray-500 dark:text-gray-400">Output/Shift</span>
                                                <div class="flex items-center gap-2">
                                                    <span class="font-medium dark:text-white">
                                                        {{ $log->output_kg_hr ? number_format($log->output_kg_hr * 12, 1) . ' kg' : '—' }}
                                                    </span>
                                                    @if($log->machine?->target_output_per_shift)
                                                        <span class="text-xs text-gray-400">≥ {{ $log->machine->target_output_per_shift }} kg</span>
                                                        @php
                                                            $outputOk = $log->output_kg_hr &&
                                                                ($log->output_kg_hr * 12) >= $log->machine->target_output_per_shift;
                                                        @endphp
                                                        <span class="text-xs font-medium px-2 py-0.5 rounded-full
                                                            {{ $outputOk
                                                                ? 'bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-400'
                                                                : 'bg-red-100 text-red-600 dark:bg-red-900/40 dark:text-red-400' }}">
                                                            {{ $outputOk ? 'OK' : 'Low' }}
                                                        </span>
                                                    @endif
                                                </div>
                                            </div>
                                            {{-- Yield --}}
                                            <div class="flex justify-between items-center">
                                                <span class="text-gray-500 dark:text-gray-400">Yield</span>
                                                <div class="flex items-center gap-2">
                                                    <span class="font-medium dark:text-white">
                                                        {{ $log->yield_value ? number_format($log->yield_value, 3) : '—' }}
                                                    </span>
                                                    @if($log->machine?->target_yield)
                                                        <span class="text-xs text-gray-400">≥ {{ $log->machine->target_yield }}</span>
                                                        @php $yieldOk = $log->yield_value && $log->yield_value >= $log->machine->target_yield; @endphp
                                                        <span class="text-xs font-medium px-2 py-0.5 rounded-full
                                                            {{ $yieldOk
                                                                ? 'bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-400'
                                                                : 'bg-red-100 text-red-600 dark:bg-red-900/40 dark:text-red-400' }}">
                                                            {{ $yieldOk ? 'OK' : 'Low' }}
                                                        </span>
                                                    @endif
                                                </div>
                                            </div>
                                            {{-- BUR --}}
                                            <div class="flex justify-between items-center">
                                                <span class="text-gray-500 dark:text-gray-400">BUR</span>
                                                <div class="flex items-center gap-2">
                                                    <span class="font-medium dark:text-white">
                                                        {{ $log->bur_value ? number_format($log->bur_value, 3) : '—' }}
                                                    </span>
                                                    @if($log->product && $log->product->target_bur_min)
                                                        <span class="text-xs text-gray-400">≥ {{ $log->product->target_bur_min }}</span>
                                                        @php $burOk = $log->bur_value && $log->bur_value >= $log->product->target_bur_min; @endphp
                                                        <span class="text-xs font-medium px-2 py-0.5 rounded-full
                                                            {{ $burOk
                                                                ? 'bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-400'
                                                                : 'bg-red-100 text-red-600 dark:bg-red-900/40 dark:text-red-400' }}">
                                                            {{ $burOk ? 'OK' : 'Low' }}
                                                        </span>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    {{-- HEATER ZONES --}}
                                    @if($log->heaterValues->count() > 0)
                                    <div class="bg-white dark:bg-gray-800 rounded-xl p-3 border border-gray-100 dark:border-gray-700">
                                        <p class="text-xs font-semibold text-blue-600 dark:text-blue-400 uppercase tracking-wider mb-2">
                                            Heater Zones
                                        </p>
                                        @php
                                            $grouped = $log->heaterValues->groupBy(fn($hv) => $hv->heaterConfig->screw_name ?? 'single');
                                            $isMultiScrew = !($grouped->has('single') && $grouped->count() === 1);
                                        @endphp
                                        @foreach($grouped as $screwName => $heaterVals)
                                            @if($isMultiScrew && $screwName !== 'single')
                                                <p class="text-xs text-blue-500 dark:text-blue-400 font-semibold mt-2 mb-1">
                                                    {{ $screwName }}
                                                </p>
                                            @endif
                                            <div class="grid grid-cols-3 gap-1.5">
                                                @foreach($heaterVals as $hv)
                                                    <div class="text-center bg-gray-50 dark:bg-gray-700 rounded-lg py-1 px-1">
                                                        <p class="text-xs text-gray-400">{{ $hv->heaterConfig->zone_name }}</p>
                                                        <p class="text-sm font-semibold dark:text-white">{{ $hv->temperature_celsius }}°</p>
                                                    </div>
                                                @endforeach
                                            </div>
                                        @endforeach
                                    </div>
                                    @endif

                                    {{-- OFF NOTE (if machine was stopped) --}}
                                    @if(!$log->machine_status && $log->off_note)
                                    <div class="bg-red-50 dark:bg-red-950/20 rounded-xl p-3 border border-red-100 dark:border-red-900/50 md:col-span-3">
                                        <p class="text-xs font-semibold text-red-600 dark:text-red-400 uppercase tracking-wider mb-1">
                                            Downtime Reason
                                        </p>
                                        <p class="text-sm text-red-700 dark:text-red-300">{{ $log->off_note }}</p>
                                    </div>
                                    @endif

                                </div>

                                <div class="flex justify-end mt-3">
                                    <a href="{{ route('parameter.edit', $log) }}"
                                       class="inline-flex items-center gap-2 px-4 py-2 bg-blue-700 hover:bg-blue-800
                                              text-white text-sm font-medium rounded-xl transition-colors
                                              dark:bg-blue-600 dark:hover:bg-blue-700">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                  d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                        </svg>
                                        Edit Parameter
                                    </a>
                                </div>

                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="15" class="px-3 py-10 text-center text-sm text-gray-500 dark:text-gray-400">
                                No records found for the selected period
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <p class="text-xs text-gray-400 mt-2">
        Click any row to see product details, heater zones, and target production.
    </p>

    {{-- ── Pagination ──────────────────────────────────────────────────────────── --}}
    <div class="mt-4">
        {{ $logs->links() }}
    </div>

@endsection
