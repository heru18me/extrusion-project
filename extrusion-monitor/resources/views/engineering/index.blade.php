@extends('layouts.app')

@section('title', 'Engineering')

@section('content')

    {{-- No x-init needed — Alpine auto-calls the data object's init() method. --}}
    <div x-data="engineeringPage({{ $selectedMachine?->id ?? 'null' }})">
        {{-- ── Machine selector, grouped by letter prefix ──────────────────────── --}}
        <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-100 dark:border-gray-800 p-6 mb-6">
            <h2 class="text-base font-semibold text-gray-700 dark:text-gray-200 mb-1">Machines</h2>
            <p class="text-sm text-gray-400 mb-4">Select a machine to view its yield trend</p>

            @forelse ($groups as $letter => $groupMachines)
                <div class="mb-3 last:mb-0">
                    <p class="text-xs font-medium text-gray-400 uppercase tracking-wide mb-2">Group {{ $letter }}</p>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($groupMachines as $machine)
                            <button
                                type="button"
                                @click="selectMachine({{ $machine->id }})"
                                :class="selectedId === {{ $machine->id }}
                                    ? 'bg-primary-600 text-white border-primary-600'
                                    : 'bg-gray-50 dark:bg-gray-800 text-gray-600 dark:text-gray-300 border-gray-200 dark:border-gray-700 hover:bg-gray-100 dark:hover:bg-gray-700'"
                                class="px-3 py-1.5 rounded-full text-sm font-medium border transition-colors"
                            >
                                {{ $machine->machine_number }}
                            </button>
                        @endforeach
                    </div>
                </div>
            @empty
                <p class="text-sm text-gray-400">No active machines.</p>
            @endforelse
        </div>

        {{-- ── Yield-over-time chart ────────────────────────────────────────────── --}}
        <div class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-100 dark:border-gray-800 p-6">
            <div class="flex items-center justify-between mb-1">
                <h2 class="text-base font-semibold text-gray-700 dark:text-gray-200">Yield Over Time</h2>
                <span
                    x-show="dieHeadSize !== null"
                    class="px-2.5 py-1 rounded-full text-xs font-medium bg-blue-100 dark:bg-blue-900 text-blue-700 dark:text-blue-300"
                >
                    Die head: <span x-text="dieHeadSize"></span> mm
                </span>
            </div>
            <p class="text-sm text-gray-400 mb-4">Yield value logged while the machine is ON</p>

            {{-- Stats row --}}
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-4" x-show="!loading && !error && hasData">
                <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-3">
                    <p class="text-xs text-gray-400 uppercase tracking-wide">Average</p>
                    <p class="text-lg font-bold text-gray-800 dark:text-white" x-text="stats.avg ?? '–'"></p>
                </div>
                <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-3">
                    <p class="text-xs text-gray-400 uppercase tracking-wide">Max</p>
                    <p class="text-lg font-bold text-gray-800 dark:text-white" x-text="stats.max ?? '–'"></p>
                </div>
                <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-3">
                    <p class="text-xs text-gray-400 uppercase tracking-wide">Min</p>
                    <p class="text-lg font-bold text-gray-800 dark:text-white" x-text="stats.min ?? '–'"></p>
                </div>
                <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-3">
                    <p class="text-xs text-gray-400 uppercase tracking-wide">Data points</p>
                    <p class="text-lg font-bold text-gray-800 dark:text-white" x-text="stats.count ?? '–'"></p>
                </div>
            </div>

            {{-- Loading / error / empty states --}}
            <div x-show="loading" class="flex items-center justify-center h-[280px] text-sm text-gray-400">
                Loading…
            </div>
            <div x-show="!loading && error" class="flex flex-col items-center justify-center h-[280px] gap-2">
                <p class="text-sm text-red-500">Failed to load yield data.</p>
                <button
                    type="button"
                    @click="loadYield(selectedId)"
                    class="px-3 py-1.5 rounded-md text-sm font-medium bg-primary-600 text-white hover:bg-primary-700"
                >
                    Retry
                </button>
            </div>
            <div x-show="!loading && !error && !hasData" class="flex items-center justify-center h-[280px] text-sm text-gray-400">
                No yield data logged yet for this machine.
            </div>

            <div x-show="!loading && !error && hasData" style="height: 280px; position: relative;">
                <canvas id="yieldChart"></canvas>
            </div>

            <p class="text-xs text-gray-400 mt-3">Offline periods are not shown.</p>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"
            integrity="sha384-e6nUZLBkQ86NJ6TVVKAeSaK8jWa3NhkYWZFomE39AvDbQWeie9PlQqM3pmYW5d1g"
            crossorigin="anonymous"></script>
    <script>
        function engineeringPage(initialMachineId) {
            return {
                selectedId: initialMachineId,
                dieHeadSize: null,
                stats: { avg: null, max: null, min: null, count: 0 },
                hasData: false,
                loading: false,
                error: false,
                chart: null,

                init() {
                    if (this.selectedId) {
                        this.loadYield(this.selectedId);
                    }
                },

                selectMachine(machineId) {
                    if (this.selectedId === machineId) return;
                    this.selectedId = machineId;
                    this.loadYield(machineId);
                },

                async loadYield(machineId) {
                    this.loading = true;
                    this.error = false;

                    try {
                        const res = await fetch(`{{ url('/engineering/machine') }}/${machineId}/yield`, {
                            headers: { 'Accept': 'application/json' },
                        });

                        if (!res.ok) throw new Error('Request failed');

                        const { data } = await res.json();

                        this.dieHeadSize = data.die_head_size;
                        this.stats = data.stats;
                        this.hasData = data.stats.count > 0;

                        // $nextTick alone can fire before the browser has
                        // applied the x-show layout change (canvas parent
                        // still display:none), which makes Chart.js compute
                        // a 0x0 canvas and crash on its first resize draw.
                        // Wait one more frame so layout has actually settled.
                        this.$nextTick(() => requestAnimationFrame(() => this.renderChart(data.labels, data.values)));
                    } catch (e) {
                        this.error = true;
                    } finally {
                        this.loading = false;
                    }
                },

                renderChart(labels, values) {
                    const el = document.getElementById('yieldChart');
                    if (!el || !this.hasData) return;

                    const avg = this.stats.avg ?? 0;

                    if (this.chart) {
                        this.chart.destroy();
                    }

                    this.chart = new Chart(el, {
                        type: 'line',
                        data: {
                            labels: labels,
                            datasets: [
                                {
                                    label: 'Yield',
                                    data: values,
                                    borderColor: 'rgba(59, 130, 246, 0.9)',
                                    backgroundColor: 'rgba(59, 130, 246, 0.1)',
                                    borderWidth: 2,
                                    pointRadius: 3,
                                    fill: true,
                                    tension: 0.3,
                                },
                                {
                                    label: 'Average',
                                    data: labels.map(() => avg),
                                    borderColor: 'rgba(107, 114, 128, 0.8)',
                                    borderWidth: 1.5,
                                    borderDash: [6, 4],
                                    pointRadius: 0,
                                    fill: false,
                                }
                            ]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: { position: 'top' },
                            },
                            scales: {
                                y: { beginAtZero: false, title: { display: true, text: 'Yield' } }
                            }
                        }
                    });
                },
            };
        }
    </script>

@endsection
