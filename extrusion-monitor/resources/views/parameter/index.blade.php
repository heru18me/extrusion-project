@extends('layouts.app')

@section('title', 'Parameter')

@section('content')

    <div class="mb-6">
        <h1 class="text-lg font-semibold text-gray-800 dark:text-gray-100">Parameter Mesin</h1>
        <p class="text-sm text-gray-400 dark:text-gray-500">Parameter dan hasil produksi terbaru tiap mesin</p>
    </div>

    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left whitespace-nowrap">
                <thead class="bg-gray-50 dark:bg-gray-700/50 text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">
                    <tr>
                        <th class="px-5 py-3">Mesin</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3">Operator</th>
                        <th class="px-5 py-3">Customer</th>
                        <th class="px-5 py-3">Produk</th>
                        <th class="px-5 py-3">RPM</th>
                        <th class="px-5 py-3">Speed</th>
                        <th class="px-5 py-3">Blower</th>
                        <th class="px-5 py-3">Output (kg/hr)</th>
                        <th class="px-5 py-3">Yield</th>
                        <th class="px-5 py-3">BUR</th>
                        <th class="px-5 py-3">Terakhir Log</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse ($statuses as $status)
                        <tr>
                            <td class="px-5 py-3 font-medium text-gray-800 dark:text-gray-100">
                                {{ $status['machine_number'] }}
                            </td>
                            <td class="px-5 py-3">
                                @if ($status['machine_status'] === true)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold
                                                 bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-400">
                                        ONLINE
                                    </span>
                                @elseif ($status['machine_status'] === false)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold
                                                 bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-400">
                                        OFFLINE
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold
                                                 bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-400">
                                        NO DATA
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-gray-600 dark:text-gray-300">{{ $status['operator_name'] ?? '—' }}</td>
                            <td class="px-5 py-3 text-gray-600 dark:text-gray-300">{{ $status['customer_name'] ?? '—' }}</td>
                            <td class="px-5 py-3 text-gray-600 dark:text-gray-300">{{ $status['product_name'] ?? '—' }}</td>
                            <td class="px-5 py-3 text-gray-600 dark:text-gray-300">
                                {{ $status['rpm'] !== null ? number_format($status['rpm'], 1) : '—' }}
                            </td>
                            <td class="px-5 py-3 text-gray-600 dark:text-gray-300">
                                {{ $status['line_speed'] !== null ? number_format($status['line_speed'], 1) : '—' }}
                            </td>
                            <td class="px-5 py-3 text-gray-600 dark:text-gray-300">
                                {{ $status['blower_hz'] !== null ? number_format($status['blower_hz'], 1) : '—' }}
                            </td>
                            <td class="px-5 py-3 text-gray-600 dark:text-gray-300">
                                {{ $status['output_kg_hr'] !== null ? number_format($status['output_kg_hr'], 2) : '—' }}
                            </td>
                            <td class="px-5 py-3 text-gray-600 dark:text-gray-300">
                                {{ $status['yield_value'] !== null ? number_format($status['yield_value'], 3) : '—' }}
                            </td>
                            <td class="px-5 py-3 text-gray-600 dark:text-gray-300">
                                {{ $status['bur_value'] !== null ? number_format($status['bur_value'], 2) : '—' }}
                            </td>
                            <td class="px-5 py-3 text-gray-400 dark:text-gray-500">
                                {{ $status['last_updated_human'] ?? '—' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="12" class="px-5 py-6 text-center text-gray-400">Belum ada data mesin</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

@endsection
