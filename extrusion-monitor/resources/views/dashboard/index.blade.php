@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')

    <div
        x-data="{
            summary: {{ json_encode($summary) }},
            groups: {{ json_encode($groups) }},
            statusMeta(status) {
                if (status.machine_status === true) {
                    return { label: 'ONLINE', accent: 'border-t-green-500', badge: 'bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-400' };
                }
                if (status.machine_status === false) {
                    return { label: 'OFFLINE', accent: 'border-t-red-500', badge: 'bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-400' };
                }
                return { label: 'NO DATA', accent: 'border-t-gray-300 dark:border-t-gray-600', badge: 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-400' };
            },
            poll() {
                fetch('{{ route('dashboard.status') }}', {
                    headers: { 'X-Requested-With': 'XMLHttpRequest',
                               'Accept': 'application/json' }
                })
                .then(r => r.json())
                .then(data => {
                    this.summary = data.summary;
                    this.groups  = data.groups;
                })
                .catch(() => {});
            }
        }"
        x-init="setInterval(() => poll(), 5000)"
    >

        {{-- ── Summary strip ─────────────────────────────────────────────────────── --}}
        <div class="grid grid-cols-2 lg:grid-cols-5 gap-4 mb-6">

            <div class="relative bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100
                        dark:border-gray-700 p-5">
                <div class="absolute top-5 right-5 w-10 h-10 rounded-full flex items-center justify-center
                            bg-green-100 dark:bg-green-900 text-green-600">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Online Sekarang</p>
                <p class="text-2xl font-bold text-gray-800 dark:text-white mt-1">{{ $onlineCount }}</p>
                <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">mesin aktif hari ini</p>
            </div>

            <div class="relative bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100
                        dark:border-gray-700 p-5">
                <div class="absolute top-5 right-5 w-10 h-10 rounded-full flex items-center justify-center
                            bg-red-100 dark:bg-red-900 text-red-500">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/>
                    </svg>
                </div>
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Offline Sekarang</p>
                <p class="text-2xl font-bold text-gray-800 dark:text-white mt-1">{{ $offlineCount }}</p>
                <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">mesin tidak beroperasi</p>
            </div>

            <div class="relative bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100
                        dark:border-gray-700 p-5">
                <div class="absolute top-5 right-5 w-10 h-10 rounded-full flex items-center justify-center
                            bg-blue-100 dark:bg-blue-900 text-blue-600">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 7.5l-9-5.25L3 7.5m18 0l-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9"/>
                    </svg>
                </div>
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Total Output Rate</p>
                <p class="text-2xl font-bold text-gray-800 dark:text-white mt-1">{{ number_format($totalOutputRate, 2) }}</p>
                <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">kg/hr hari ini</p>
            </div>

            <div class="relative bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100
                        dark:border-gray-700 p-5">
                <div class="absolute top-5 right-5 w-10 h-10 rounded-full flex items-center justify-center
                            bg-yellow-100 dark:bg-yellow-900 text-yellow-600">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z"/>
                    </svg>
                </div>
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Avg Yield</p>
                <p class="text-2xl font-bold text-gray-800 dark:text-white mt-1">{{ number_format($avgYield, 2) }}</p>
                <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">kg/hr per RPM hari ini</p>
            </div>

            <div class="relative bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100
                        dark:border-gray-700 p-5">
                <div class="absolute top-5 right-5 w-10 h-10 rounded-full flex items-center justify-center
                            bg-purple-100 dark:bg-purple-900 text-purple-600">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 13.125h3.375v6.75H3v-6.75zm7.313-6.75h3.374v13.5h-3.374V6.375zm7.312 3.375h3.375v10.125h-3.375V9.75z"/>
                    </svg>
                </div>
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Utilitas Bulan Ini</p>
                <p class="text-2xl font-bold text-gray-800 dark:text-white mt-1">{{ $utilityPercent }}%</p>
                <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">dari total log {{ now()->translatedFormat('F') }}</p>
            </div>

        </div>

        {{-- ── Machine grid grouped by section ───────────────────────────────────── --}}
        @foreach (['A', 'B', 'C', 'D'] as $letter)
            <div class="mb-8" x-show="groups['{{ $letter }}'] && groups['{{ $letter }}'].length > 0">
                <h2 class="text-sm font-semibold text-gray-600 dark:text-gray-300 uppercase tracking-wide mb-3">
                    Group {{ $letter }}
                </h2>

                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 xl:grid-cols-6 gap-4">
                    <template x-for="status in (groups['{{ $letter }}'] || [])" :key="status.machine_id">
                        <div
                            class="relative flex flex-col gap-2 rounded-lg border border-gray-200 dark:border-gray-700
                                   border-t-4 bg-white dark:bg-gray-800 shadow-sm p-4"
                            :class="statusMeta(status).accent"
                        >
                            <div class="flex items-start justify-between gap-2">
                                <p class="text-2xl font-bold leading-none text-gray-900 dark:text-gray-50" x-text="status.machine_number"></p>

                                <span
                                    x-show="status.input_mode === 'iot'"
                                    class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold
                                           bg-primary-100 text-primary-700 dark:bg-primary-900/40 dark:text-primary-300"
                                >
                                    IoT
                                </span>
                            </div>

                            <span
                                class="inline-flex w-fit items-center px-2 py-0.5 rounded-full text-xs font-semibold"
                                :class="statusMeta(status).badge"
                                x-text="statusMeta(status).label"
                            ></span>

                            <div class="text-xs text-gray-500 dark:text-gray-400 space-y-0.5 mt-1">
                                <p>
                                    <span class="font-medium text-gray-600 dark:text-gray-300">Operator</span>:
                                    <span x-text="status.operator_name || '—'"></span>
                                </p>
                                <p>
                                    <span class="font-medium text-gray-600 dark:text-gray-300">Last updated</span>:
                                    <span x-text="status.last_updated_human || '—'"></span>
                                </p>
                            </div>

                            <p
                                x-show="status.machine_status === false && status.off_note"
                                class="text-xs text-red-600 dark:text-red-400 border-t border-gray-100 dark:border-gray-700 pt-2 mt-1"
                            >
                                <span class="font-semibold">Downtime note</span>: <span x-text="status.off_note"></span>
                            </p>
                        </div>
                    </template>
                </div>
            </div>
        @endforeach

        {{-- ── Log Terbaru ───────────────────────────────────────────────────────── --}}
        <div class="mb-8">
            <h2 class="font-semibold text-gray-700 dark:text-gray-200 mb-3">Log Terbaru</h2>

            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-gray-50 dark:bg-gray-700/50 text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">
                            <tr>
                                <th class="px-5 py-3">Mesin</th>
                                <th class="px-5 py-3">Operator</th>
                                <th class="px-5 py-3">Status</th>
                                <th class="px-5 py-3">Output</th>
                                <th class="px-5 py-3">Yield</th>
                                <th class="px-5 py-3">Waktu</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            @forelse ($recentLogs as $log)
                                <tr>
                                    <td class="px-5 py-3 font-medium text-gray-800 dark:text-gray-100">{{ $log->machine->machine_number }}</td>
                                    <td class="px-5 py-3 text-gray-600 dark:text-gray-300">{{ $log->operator->name }}</td>
                                    <td class="px-5 py-3">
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
                                        @endif
                                    </td>
                                    <td class="px-5 py-3 text-gray-600 dark:text-gray-300">{{ $log->output_kg_hr !== null ? number_format($log->output_kg_hr, 2) : '—' }}</td>
                                    <td class="px-5 py-3 text-gray-600 dark:text-gray-300">{{ $log->yield_value !== null ? number_format($log->yield_value, 2) : '—' }}</td>
                                    <td class="px-5 py-3 text-gray-400 dark:text-gray-500">{{ $log->logged_at->diffForHumans() }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-5 py-6 text-center text-gray-400">Belum ada log hari ini</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>

@endsection
