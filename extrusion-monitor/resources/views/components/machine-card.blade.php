@props(['status'])

@php
    $machineStatus = $status['machine_status'];
    $isIot = ($status['input_mode'] ?? null) === 'iot';

    $statusMeta = match (true) {
        $machineStatus === true  => [
            'label'  => 'ONLINE',
            'accent' => 'border-t-green-500',
            'badge'  => 'bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-400',
        ],
        $machineStatus === false => [
            'label'  => 'OFFLINE',
            'accent' => 'border-t-red-500',
            'badge'  => 'bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-400',
        ],
        default => [
            'label'  => 'NO DATA',
            'accent' => 'border-t-gray-300 dark:border-t-gray-600',
            'badge'  => 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-400',
        ],
    };
@endphp

<div class="relative flex flex-col gap-2 rounded-lg border border-gray-200 dark:border-gray-700
            border-t-4 {{ $statusMeta['accent'] }}
            bg-white dark:bg-gray-800 shadow-sm p-4">

    <div class="flex items-start justify-between gap-2">
        <p class="text-2xl font-bold leading-none text-gray-900 dark:text-gray-50">
            {{ $status['machine_number'] }}
        </p>

        @if ($isIot)
            <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold
                         bg-primary-100 text-primary-700 dark:bg-primary-900/40 dark:text-primary-300">
                IoT
            </span>
        @endif
    </div>

    <span class="inline-flex w-fit items-center px-2 py-0.5 rounded-full text-xs font-semibold {{ $statusMeta['badge'] }}">
        {{ $statusMeta['label'] }}
    </span>

    <div class="text-xs text-gray-500 dark:text-gray-400 space-y-0.5 mt-1">
        <p>
            <span class="font-medium text-gray-600 dark:text-gray-300">Operator</span>:
            {{ $status['operator_name'] ?? '—' }}
        </p>
        <p>
            <span class="font-medium text-gray-600 dark:text-gray-300">Last updated</span>:
            {{ $status['last_logged_at']?->diffForHumans() ?? '—' }}
        </p>
    </div>

    @if ($machineStatus === false && $status['off_note'])
        <p class="text-xs text-red-600 dark:text-red-400 border-t border-gray-100 dark:border-gray-700 pt-2 mt-1">
            <span class="font-semibold">Downtime note</span>: {{ $status['off_note'] }}
        </p>
    @endif
</div>
