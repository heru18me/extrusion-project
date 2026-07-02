@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')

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
                <p class="text-2xl font-bold leading-none text-gray-900 dark:text-gray-50">{{ $summary['online'] }}</p>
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
                <p class="text-2xl font-bold leading-none text-gray-900 dark:text-gray-50">{{ $summary['offline'] }}</p>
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
                <p class="text-2xl font-bold leading-none text-gray-900 dark:text-gray-50">{{ $summary['no_data'] }}</p>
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
                <p class="text-2xl font-bold leading-none text-gray-900 dark:text-gray-50">{{ $summary['total'] }}</p>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Total machines</p>
            </div>
        </div>

    </div>

    {{-- ── Machine grid grouped by section ───────────────────────────────────── --}}
    @foreach (['A', 'B', 'C', 'D'] as $letter)
        @php $groupStatuses = $groups->get($letter, collect()); @endphp

        @if ($groupStatuses->isNotEmpty())
            <div class="mb-8">
                <h2 class="text-sm font-semibold text-gray-600 dark:text-gray-300 uppercase tracking-wide mb-3">
                    Group {{ $letter }}
                </h2>

                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 xl:grid-cols-6 gap-4">
                    @foreach ($groupStatuses as $status)
                        <x-machine-card :status="$status"/>
                    @endforeach
                </div>
            </div>
        @endif
    @endforeach

@endsection
