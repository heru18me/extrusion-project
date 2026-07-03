@extends('layouts.app')

@section('title', 'Settings')

@section('content')

    <div class="max-w-2xl rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800
                shadow-sm divide-y divide-gray-100 dark:divide-gray-700">

        <a href="{{ route('settings.display') }}"
           class="flex items-center justify-between gap-3 p-5
                  hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors">
            <div class="min-w-0">
                <p class="text-sm font-semibold text-gray-800 dark:text-gray-100">Display configuration</p>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                    Grid layout, slide interval, and public wall display access
                </p>
            </div>
            <svg class="w-5 h-5 flex-shrink-0 text-gray-400 dark:text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
            </svg>
        </a>

    </div>

@endsection
