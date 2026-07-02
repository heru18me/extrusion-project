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
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">

            <div class="flex items-center gap-3 rounded-lg border border-gray-200 dark:border-gray-700
                        bg-white dark:bg-gray-800 shadow-sm p-4">
                <div class="w-10 h-10 flex-shrink-0 rounded-full flex items-center justify-center
                            bg-green-100 dark:bg-green-900/40 text-green-600 dark:text-green-400">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                </div>
                <div class="min-w-0">
                    <p class="text-2xl font-bold leading-none text-gray-900 dark:text-gray-50" x-text="summary.online"></p>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Online</p>
                </div>
            </div>

            <div class="flex items-center gap-3 rounded-lg border border-gray-200 dark:border-gray-700
                        bg-white dark:bg-gray-800 shadow-sm p-4">
                <div class="w-10 h-10 flex-shrink-0 rounded-full flex items-center justify-center
                            bg-red-100 dark:bg-red-900/40 text-red-600 dark:text-red-400">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </div>
                <div class="min-w-0">
                    <p class="text-2xl font-bold leading-none text-gray-900 dark:text-gray-50" x-text="summary.offline"></p>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Offline</p>
                </div>
            </div>

            <div class="flex items-center gap-3 rounded-lg border border-gray-200 dark:border-gray-700
                        bg-white dark:bg-gray-800 shadow-sm p-4">
                <div class="w-10 h-10 flex-shrink-0 rounded-full flex items-center justify-center
                            bg-gray-100 dark:bg-gray-700 text-gray-500 dark:text-gray-400">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <div class="min-w-0">
                    <p class="text-2xl font-bold leading-none text-gray-900 dark:text-gray-50" x-text="summary.no_data"></p>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">No data</p>
                </div>
            </div>

            <div class="flex items-center gap-3 rounded-lg border border-gray-200 dark:border-gray-700
                        bg-white dark:bg-gray-800 shadow-sm p-4">
                <div class="w-10 h-10 flex-shrink-0 rounded-full flex items-center justify-center
                            bg-primary-100 dark:bg-primary-900/40 text-primary-700 dark:text-primary-300">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-2 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                    </svg>
                </div>
                <div class="min-w-0">
                    <p class="text-2xl font-bold leading-none text-gray-900 dark:text-gray-50" x-text="summary.total"></p>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Total machines</p>
                </div>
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

    </div>

@endsection
