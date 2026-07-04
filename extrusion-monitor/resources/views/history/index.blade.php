@extends('layouts.app')

@section('title', 'History')

@section('content')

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
    <div class="rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                <thead class="bg-gray-50 dark:bg-gray-900/40">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 dark:text-gray-300 uppercase tracking-wide">Machine</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 dark:text-gray-300 uppercase tracking-wide">Operator</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 dark:text-gray-300 uppercase tracking-wide">Customer</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 dark:text-gray-300 uppercase tracking-wide">Product</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 dark:text-gray-300 uppercase tracking-wide">Rev.</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 dark:text-gray-300 uppercase tracking-wide">Shift</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 dark:text-gray-300 uppercase tracking-wide">Status</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold text-gray-600 dark:text-gray-300 uppercase tracking-wide">RPM</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold text-gray-600 dark:text-gray-300 uppercase tracking-wide">Speed</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold text-gray-600 dark:text-gray-300 uppercase tracking-wide">Blower</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold text-gray-600 dark:text-gray-300 uppercase tracking-wide">Output (Kg/Hr)</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold text-gray-600 dark:text-gray-300 uppercase tracking-wide">Yield</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold text-gray-600 dark:text-gray-300 uppercase tracking-wide">BUR</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 dark:text-gray-300 uppercase tracking-wide">Logged at</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse ($logs as $log)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/40">
                            <td class="px-4 py-3 text-sm font-medium text-gray-900 dark:text-gray-50 whitespace-nowrap">
                                {{ $log->machine?->machine_number ?? '—' }}
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-300 whitespace-nowrap">
                                {{ $log->operator?->name ?? '—' }}
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-300 whitespace-nowrap">
                                {{ $log->customer?->name ?? '—' }}
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-300 whitespace-nowrap">
                                {{ $log->product?->item_name ?? '—' }}
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-300 whitespace-nowrap">
                                {{ $log->product?->revision ?? '—' }}
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-300 whitespace-nowrap">
                                {{ $log->shift === 1 ? 'Morning shift' : 'Night shift' }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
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
                            <td class="px-4 py-3 text-sm text-right text-gray-700 dark:text-gray-300 whitespace-nowrap">
                                {{ $log->rpm !== null ? number_format($log->rpm, 1) : '—' }}
                            </td>
                            <td class="px-4 py-3 text-sm text-right text-gray-700 dark:text-gray-300 whitespace-nowrap">
                                {{ $log->line_speed !== null ? number_format($log->line_speed, 1) : '—' }}
                            </td>
                            <td class="px-4 py-3 text-sm text-right text-gray-700 dark:text-gray-300 whitespace-nowrap">
                                {{ $log->blower_hz !== null ? number_format($log->blower_hz, 1) : '—' }}
                            </td>
                            <td class="px-4 py-3 text-sm text-right text-gray-700 dark:text-gray-300 whitespace-nowrap">
                                {{ $log->output_kg_hr !== null ? number_format($log->output_kg_hr, 2) : '—' }}
                            </td>
                            <td class="px-4 py-3 text-sm text-right text-gray-700 dark:text-gray-300 whitespace-nowrap">
                                {{ $log->yield_value !== null ? number_format($log->yield_value, 3) : '—' }}
                            </td>
                            <td class="px-4 py-3 text-sm text-right text-gray-700 dark:text-gray-300 whitespace-nowrap">
                                {{ $log->bur_value !== null ? number_format($log->bur_value, 3) : '—' }}
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-300 whitespace-nowrap">
                                {{ $log->logged_at?->format('d M Y H:i') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="14" class="px-4 py-10 text-center text-sm text-gray-500 dark:text-gray-400">
                                No records found for the selected period
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- ── Pagination ──────────────────────────────────────────────────────────── --}}
    <div class="mt-4">
        {{ $logs->links() }}
    </div>

@endsection
