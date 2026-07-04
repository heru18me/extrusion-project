@extends('layouts.app')

@section('title', 'Heater Zones — ' . $machine->machine_number)

@section('content')

    @php
        $isSingleScrew = $machine->heaterConfigs->pluck('screw_name')->filter()->isEmpty();
    @endphp

    <div x-data="heaterPage()">

        {{-- ── Breadcrumb ──────────────────────────────────────────────────────── --}}
        <nav class="mb-4 text-sm text-gray-500 dark:text-gray-400">
            <a href="{{ route('settings') }}" class="hover:text-primary-700 dark:hover:text-primary-400 transition-colors">
                Settings
            </a>
            <span class="mx-1.5">/</span>
            <span>{{ $machine->machine_number }}</span>
            <span class="mx-1.5">/</span>
            <span class="text-gray-800 dark:text-gray-200 font-medium">Heater Zones</span>
        </nav>

        {{-- ── Flash success ───────────────────────────────────────────────────── --}}
        @if (session('success'))
            <div
                x-data="{ show: true }"
                x-init="setTimeout(() => show = false, 3000)"
                x-show="show"
                x-transition
                class="mb-4 rounded-md border border-green-200 dark:border-green-800
                       bg-green-50 dark:bg-green-900/30 px-4 py-3 text-sm text-green-700 dark:text-green-400"
            >
                {{ session('success') }}
            </div>
        @endif

        {{-- ── Validation errors ───────────────────────────────────────────────── --}}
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

        {{-- ── Page header ─────────────────────────────────────────────────────── --}}
        <div class="flex items-center justify-between mb-6">
            <h1 class="text-lg font-semibold text-gray-900 dark:text-gray-100">
                Heater zones — {{ $machine->machine_number }}
            </h1>
            <button
                type="button"
                @click="openAdd()"
                class="inline-flex items-center px-4 py-2 rounded-md text-sm font-medium text-white
                       bg-primary-700 hover:bg-primary-800 dark:bg-primary-600 dark:hover:bg-primary-700
                       focus:outline-none focus:ring-2 focus:ring-primary-500 transition-colors"
            >
                Add zone
            </button>
        </div>

        {{-- ── Heater zones table ──────────────────────────────────────────────── --}}
        <div class="rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                    <thead class="bg-gray-50 dark:bg-gray-900/40">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Order</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Zone</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Status</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        @forelse ($heaterGroups as $screwName => $zones)
                            @if (!$isSingleScrew)
                                <tr class="bg-gray-50 dark:bg-gray-900/40">
                                    <td colspan="4" class="px-4 py-2 text-xs font-semibold text-gray-600 dark:text-gray-300 uppercase tracking-wide">
                                        {{ $screwName }}
                                    </td>
                                </tr>
                            @endif

                            @foreach ($zones as $zone)
                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                                    <td class="px-4 py-3 text-sm text-gray-500 dark:text-gray-400 whitespace-nowrap">
                                        {{ $zone->order_position }}
                                    </td>
                                    <td class="px-4 py-3 text-sm font-medium text-gray-900 dark:text-gray-100 whitespace-nowrap">
                                        {{ $zone->zone_name }}
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        @if ($zone->is_active)
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold
                                                         bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-400">
                                                Active
                                            </span>
                                        @else
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold
                                                         bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-400">
                                                Inactive
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap">
                                        <form
                                            method="POST"
                                            action="{{ route('setting.heater.toggle', $zone) }}"
                                            @if ($zone->is_active)
                                                onsubmit="return confirm('Deactivate zone {{ $zone->zone_name }}?')"
                                            @endif
                                        >
                                            @csrf
                                            @method('PATCH')
                                            <button
                                                type="submit"
                                                class="inline-flex items-center px-3 py-1.5 rounded-md text-xs font-medium
                                                       border border-gray-300 dark:border-gray-600
                                                       text-gray-700 dark:text-gray-300
                                                       hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors"
                                            >
                                                {{ $zone->is_active ? 'Deactivate' : 'Activate' }}
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-10 text-center text-sm text-gray-500 dark:text-gray-400">
                                    No heater zones configured
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- ── Add zone modal ──────────────────────────────────────────────────── --}}
        <div
            x-show="showAddModal"
            x-transition
            class="fixed inset-0 z-40 flex items-center justify-center p-4 bg-black/50"
            style="display: none"
        >
            <div
                @click.outside="closeAdd()"
                class="w-full max-w-lg rounded-lg bg-white dark:bg-gray-800 shadow-lg p-5 max-h-[90vh] overflow-y-auto"
            >
                <h2 class="text-base font-semibold text-gray-900 dark:text-gray-100 mb-4">Add zone</h2>

                <form method="POST" action="{{ route('setting.heater.store', $machine) }}">
                    @csrf

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
                        <div>
                            <label for="add_screw_name" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                Screw
                            </label>
                            <input
                                type="text"
                                id="add_screw_name"
                                name="screw_name"
                                placeholder="Leave empty for single screw"
                                class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100
                                       shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm"
                            >
                        </div>

                        <div>
                            <label for="add_zone_name" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                Zone name
                            </label>
                            <input
                                type="text"
                                id="add_zone_name"
                                name="zone_name"
                                placeholder="e.g. C1, C2, AD"
                                class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100
                                       shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm"
                            >
                        </div>

                        <div class="sm:col-span-2">
                            <label for="add_order_position" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                Display order
                            </label>
                            <input
                                type="number"
                                id="add_order_position"
                                name="order_position"
                                min="1"
                                step="1"
                                class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100
                                       shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm"
                            >
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-3">
                        <button
                            type="button"
                            @click="closeAdd()"
                            class="inline-flex items-center px-4 py-2 rounded-md text-sm font-medium
                                   text-gray-700 dark:text-gray-300
                                   hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            class="inline-flex items-center px-4 py-2 rounded-md text-sm font-medium text-white
                                   bg-primary-700 hover:bg-primary-800 dark:bg-primary-600 dark:hover:bg-primary-700
                                   focus:outline-none focus:ring-2 focus:ring-primary-500 transition-colors"
                        >
                            Save
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('heaterPage', () => ({
                showAddModal: @json($errors->any()),

                openAdd() {
                    this.showAddModal = true;
                },
                closeAdd() {
                    this.showAddModal = false;
                },
            }));
        });
    </script>

@endsection
