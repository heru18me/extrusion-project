@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')

    @php
        // Latest log per machine in current shift
        $latestLogPerMachine = $shiftLogs
            ->groupBy('machine_id')
            ->map(fn ($logs) => $logs->sortByDesc('logged_at')->first());

        // Only ONLINE machines (latest log machine_status = true)
        $onlineMachineIds = $latestLogPerMachine
            ->filter(fn ($log) => $log->machine_status === true)
            ->keys();

        $chartMachines = $machines
            ->whereIn('id', $onlineMachineIds)
            ->map(function ($machine) use ($shiftEstimations) {
                $estimation = $shiftEstimations[$machine->id] ?? [];

                return [
                    'machine_number'   => $machine->machine_number,
                    'machine_id'       => $machine->id,
                    'estimated_output' => $estimation['estimated_output'] ?? 0,
                    'target'           => $machine->target_output_per_shift ?? 0,
                    'running_hours'    => $estimation['running_hours'] ?? 0,
                    'downtime_hours'   => $estimation['downtime_hours'] ?? 0,
                ];
            })
            ->sortBy('machine_number')
            ->values();

        $chartLabels   = $chartMachines->pluck('machine_number')->toJson();
        $chartActual   = $chartMachines->map(fn ($e) => round($e['estimated_output'] ?? 0, 2))->toJson();
        $chartTargets  = $chartMachines->map(fn ($e) => round($e['target'] ?? 0, 2))->toJson();
        $chartRunning  = $chartMachines->map(fn ($e) => round($e['running_hours'] ?? 0, 1))->toJson();
        $chartDowntime = $chartMachines->map(fn ($e) => round($e['downtime_hours'] ?? 0, 1))->toJson();
    @endphp

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('shiftTable', () => ({
                activeGroup: 'All',
                showToggle: false,
                cols: {
                    machine:   { label: 'Machine',   visible: true },
                    operator:  { label: 'Operator',  visible: true },
                    shift:     { label: 'Shift',     visible: false },
                    status:    { label: 'Status',    visible: true },
                    customer:  { label: 'Customer',  visible: true },
                    product:   { label: 'Product',   visible: true },
                    rpm:       { label: 'RPM',       visible: true },
                    speed:     { label: 'Speed',     visible: true },
                    blower:    { label: 'Blower',    visible: true },
                    output:    { label: 'Output',    visible: true },
                    yield:     { label: 'Yield',     visible: false },
                    bur:       { label: 'BUR',       visible: false },
                    heater:    { label: 'Heater',    visible: false },
                    target:    { label: 'Target',    visible: true },
                    logged_at: { label: 'Logged at', visible: true },
                },
            }));
        });
    </script>

    <div>

        {{-- ── Summary strip ─────────────────────────────────────────────────────── --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">

            <div class="relative bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100
                        dark:border-gray-700 p-5">
                <div class="absolute top-5 right-5 w-10 h-10 rounded-full flex items-center justify-center
                            bg-green-100 dark:bg-green-900 text-green-600">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Online Machines</p>
                <p class="text-2xl font-bold text-gray-800 dark:text-white mt-1">{{ $onlineCount }}</p>
                <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">machines running</p>
            </div>

            <div class="relative bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100
                        dark:border-gray-700 p-5">
                <div class="absolute top-5 right-5 w-10 h-10 rounded-full flex items-center justify-center
                            bg-red-100 dark:bg-red-900 text-red-500">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/>
                    </svg>
                </div>
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Offline Machines</p>
                <p class="text-2xl font-bold text-gray-800 dark:text-white mt-1">{{ $offlineCount }}</p>
                <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">machines stopped</p>
            </div>

            <div class="relative bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100
                        dark:border-gray-700 p-5">
                <div class="absolute top-5 right-5 w-10 h-10 rounded-full flex items-center justify-center
                            bg-blue-100 dark:bg-blue-900 text-blue-600">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 7.5l-9-5.25L3 7.5m18 0l-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9"/>
                    </svg>
                </div>
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Estimate Total Output</p>
                <p class="text-2xl font-bold text-gray-800 dark:text-white mt-1">{{ number_format($totalEstimatedOutput, 2) }} kg</p>
                <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">estimated this shift</p>
            </div>

            <div class="relative bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100
                        dark:border-gray-700 p-5">
                <div class="absolute top-5 right-5 w-10 h-10 rounded-full flex items-center justify-center
                            bg-purple-100 dark:bg-purple-900 text-purple-600">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Shift</p>
                <p class="text-2xl font-bold text-gray-800 dark:text-white mt-1">{{ $shift['label'] }}</p>
                <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">
                    {{ \Carbon\Carbon::parse($shift['start'])->format('H:i') }} – {{ \Carbon\Carbon::parse($shift['end'])->format('H:i') }}
                </p>
            </div>

        </div>

        {{-- ── ROW: Target Output full width ───────────────────────────────────────── --}}
        <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-100 dark:border-gray-800 p-6 mb-6">
            <h2 class="text-base font-semibold text-gray-700 dark:text-gray-200 mb-1">Target Output Estimation — {{ $shift['label'] }}</h2>
            <p class="text-sm text-gray-400 mb-1">Estimated output vs target per machine (online only)</p>
            <div class="mt-4 overflow-x-auto">
                <div style="min-width: {{ max(800, $chartMachines->count() * 80) }}px; height: 280px; position: relative;">
                    <canvas id="targetOutputChart"></canvas>
                </div>
            </div>
        </div>

        {{-- ── ROW: Output Rate Trend + Machine Status side by side ────────────────── --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">

            {{-- Output Rate Trend --}}
            <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-100 dark:border-gray-800 p-6">
                <h2 class="text-base font-semibold text-gray-700 dark:text-gray-200 mb-1">Output Rate Trend</h2>
                <p class="text-sm text-gray-400 mb-1">Total estimated output per day (last 7 days)</p>
                <div class="mt-4" style="height: 220px; position: relative;">
                    <canvas id="trendChart"></canvas>
                </div>
            </div>

            {{-- Machine Status --}}
            <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-100 dark:border-gray-800 p-6">
                <h2 class="text-base font-semibold text-gray-700 dark:text-gray-200 mb-1">Machine Status Today</h2>
                <p class="text-sm text-gray-400 mb-1">Online / Offline / NO DATA distribution</p>
                <div class="mt-4" style="height: 220px; position: relative;">
                    <canvas id="donutChart"></canvas>
                </div>
                <div class="flex justify-center gap-4 mt-3 text-xs text-gray-500 dark:text-gray-400">
                    <span class="flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-green-500 inline-block"></span>
                        Online: {{ $onlineCount }}
                    </span>
                    <span class="flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-red-500 inline-block"></span>
                        Offline: {{ $offlineCount }}
                    </span>
                    <span class="flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-gray-500 inline-block"></span>
                        NO DATA: {{ $noDataCount }}
                    </span>
                </div>

                @php
                    $noDataMachines = collect($machineStatuses)
                        ->filter(fn ($s) => is_null($s['machine_status']))
                        ->pluck('machine_number')
                        ->sort()
                        ->values();
                @endphp

                @if($noDataMachines->isNotEmpty())
                <div class="mt-3 pt-3 border-t border-gray-100 dark:border-gray-700">
                    <p class="text-[10px] font-medium text-gray-400 dark:text-gray-500 uppercase tracking-wide mb-1.5">
                        NO DATA Machines
                    </p>
                    <div class="flex flex-wrap gap-1">
                        @foreach($noDataMachines as $mn)
                            <span class="px-1.5 py-0.5 text-[10px] rounded bg-gray-100 dark:bg-gray-700
                                         text-gray-500 dark:text-gray-400">
                                {{ $mn }}
                            </span>
                        @endforeach
                    </div>
                </div>
                @endif
            </div>

        </div>

        {{-- ── ROW: Estimated Output per Group full width ──────────────────────────── --}}
        <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-100 dark:border-gray-800 p-6 mb-6">
            <h2 class="text-base font-semibold text-gray-700 dark:text-gray-200 mb-1">Estimated Output per Group</h2>
            <p class="text-sm text-gray-400 mb-1">Total kg this shift</p>
            <div class="mt-4" style="height: 220px; position: relative;">
                <canvas id="groupChart"></canvas>
            </div>
        </div>

        {{-- ── Current Shift table ───────────────────────────────────────────────── --}}
        <div class="mb-6">
            <h2 class="text-lg font-semibold text-gray-900 dark:text-white">
                Current Shift — {{ $shift['label'] }}
            </h2>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                Machine logs from {{ \Carbon\Carbon::parse($shift['start'])->format('H:i') }}
                to {{ \Carbon\Carbon::parse($shift['end'])->format('H:i') }}
                ({{ $shiftLogs->count() }} entries)
            </p>
        </div>

        <div class="mb-8" x-data="shiftTable">

            <div class="flex items-center justify-between mb-3 flex-wrap gap-2">
                <div class="flex gap-2 flex-wrap">
                    @foreach (['All', 'A', 'B', 'C', 'D'] as $grp)
                        <button type="button" @click="activeGroup = '{{ $grp }}'"
                            :class="activeGroup === '{{ $grp }}'
                                ? 'bg-blue-700 text-white'
                                : 'bg-white dark:bg-gray-800 text-gray-600 dark:text-gray-400 border border-gray-200 dark:border-gray-700'"
                            class="px-3 py-1.5 text-xs font-medium rounded-lg transition-colors">
                            {{ $grp === 'All' ? 'All Groups' : 'Group ' . $grp }}
                        </button>
                    @endforeach
                </div>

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
                        @forelse ($shiftLogs as $log)
                        <tr x-show="activeGroup === 'All' || activeGroup === '{{ substr($log->machine->machine_number ?? '', 0, 1) }}'"
                            class="hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors">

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
                                No logs recorded for the current shift
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"
            integrity="sha384-e6nUZLBkQ86NJ6TVVKAeSaK8jWa3NhkYWZFomE39AvDbQWeie9PlQqM3pmYW5d1g"
            crossorigin="anonymous"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function () {

        // ─── CHART 1: Target Output Estimation ───────────────────────
        const targetOutputEl = document.getElementById('targetOutputChart');
        if (targetOutputEl) {
            const actualData   = {!! $chartActual !!};
            const targetData   = {!! $chartTargets !!};
            const runningData  = {!! $chartRunning !!};
            const downtimeData = {!! $chartDowntime !!};
            const labels       = {!! $chartLabels !!};

            // Estimated Output bars = always BLUE
            const barColors = actualData.map(() => 'rgba(59, 130, 246, 0.8)');

            new Chart(targetOutputEl, {
                data: {
                    labels: labels,
                    datasets: [
                        {
                            type: 'bar',
                            label: 'Estimated Output (kg)',
                            data: actualData,
                            backgroundColor: barColors,
                            borderColor: 'rgba(59, 130, 246, 1)',
                            borderWidth: 1,
                            borderRadius: 4,
                            order: 1,
                            barPercentage: 0.4,
                            categoryPercentage: 0.8,
                        },
                        {
                            type: 'bar',
                            label: 'Target (kg)',
                            data: targetData,
                            backgroundColor: 'rgba(34, 197, 94, 0.3)',
                            borderColor: 'rgba(34, 197, 94, 0.9)',
                            borderWidth: 1.5,
                            borderRadius: 4,
                            order: 2,
                            barPercentage: 0.4,
                            categoryPercentage: 0.8,
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        tooltip: {
                            callbacks: {
                                afterBody: function (ctx) {
                                    const i = ctx[0].dataIndex;
                                    return [
                                        'Running: ' + (runningData[i] ?? 0) + ' hr',
                                        'Downtime: ' + (downtimeData[i] ?? 0) + ' hr',
                                    ];
                                }
                            }
                        },
                        legend: { position: 'top' }
                    },
                    scales: {
                        x: {
                            stacked: false,
                        },
                        y: {
                            beginAtZero: true,
                            stacked: false,
                            title: { display: true, text: 'kg' }
                        }
                    }
                }
            });
        }

        // ─── CHART 2: Output Rate Trend ──────────────────────────────
        const trendEl = document.getElementById('trendChart');
        if (trendEl) {
            const trendLabels = {!! collect($outputTrend)->pluck('date')->toJson() !!};
            const trendData   = {!! collect($outputTrend)->pluck('output')->toJson() !!};

            new Chart(trendEl, {
                type: 'line',
                data: {
                    labels: trendLabels,
                    datasets: [{
                        label: 'Total Output (kg)',
                        data: trendData,
                        borderColor: 'rgba(99, 102, 241, 0.9)',
                        backgroundColor: 'rgba(99, 102, 241, 0.1)',
                        borderWidth: 2,
                        pointRadius: 4,
                        fill: true,
                        tension: 0.3,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        y: { beginAtZero: true, title: { display: true, text: 'kg' } }
                    }
                }
            });
        }

        // ─── CHART 3: Donut / Machine Status ──────────────────────────
        const donutEl = document.getElementById('donutChart');
        if (donutEl) {
            new Chart(donutEl, {
                type: 'doughnut',
                data: {
                    labels: ['Online', 'Offline', 'NO DATA'],
                    datasets: [{
                        data: [{{ $onlineCount }}, {{ $offlineCount }}, {{ $noDataCount }}],
                        backgroundColor: ['#22c55e', '#ef4444', '#6b7280'],
                        borderWidth: 2,
                        borderColor: 'transparent',
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    cutout: '65%',
                }
            });
        }

        // ─── CHART 4: Estimated Output per Group ─────────────────────
        const groupEl = document.getElementById('groupChart');
        if (groupEl) {
            @php
                $groupData = [];
                foreach (['A', 'B', 'C', 'D'] as $grp) {
                    $groupData[$grp] = collect($shiftEstimations)
                        ->filter(fn ($e) => strtoupper(substr($e['machine_number'] ?? '', 0, 1)) === $grp)
                        ->sum('estimated_output');
                }
            @endphp

            new Chart(groupEl, {
                type: 'bar',
                data: {
                    labels: ['Group A', 'Group B', 'Group C', 'Group D'],
                    datasets: [{
                        label: 'Estimated Output (kg)',
                        data: [
                            {{ round($groupData['A'] ?? 0, 2) }},
                            {{ round($groupData['B'] ?? 0, 2) }},
                            {{ round($groupData['C'] ?? 0, 2) }},
                            {{ round($groupData['D'] ?? 0, 2) }},
                        ],
                        backgroundColor: [
                            'rgba(59, 130, 246, 0.8)',
                            'rgba(16, 185, 129, 0.8)',
                            'rgba(245, 158, 11, 0.8)',
                            'rgba(239, 68, 68, 0.8)',
                        ],
                        borderRadius: 4,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        y: { beginAtZero: true, title: { display: true, text: 'kg' } }
                    }
                }
            });
        }

    }); // end DOMContentLoaded
    </script>

@endsection
