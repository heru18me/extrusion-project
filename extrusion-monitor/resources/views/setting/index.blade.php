@extends('layouts.app')

@section('title', 'Settings')

@section('content')

    <div x-data="settingPage()">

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
            <h1 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Settings</h1>
            <button
                type="button"
                @click="openAdd()"
                class="inline-flex items-center px-4 py-2 rounded-md text-sm font-medium text-white
                       bg-primary-700 hover:bg-primary-800 dark:bg-primary-600 dark:hover:bg-primary-700
                       focus:outline-none focus:ring-2 focus:ring-primary-500 transition-colors"
            >
                Add machine
            </button>
        </div>

        {{-- ── Display configuration link ──────────────────────────────────────── --}}
        <a
            href="{{ route('settings.display') }}"
            class="mb-6 flex items-center gap-4 rounded-lg border border-gray-200 dark:border-gray-700
                   bg-white dark:bg-gray-800 shadow-sm p-5
                   hover:border-primary-300 dark:hover:border-primary-700
                   hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors"
        >
            <div class="flex-shrink-0 w-10 h-10 rounded-full flex items-center justify-center
                        bg-primary-100 dark:bg-primary-900/40">
                <svg class="w-5 h-5 text-primary-700 dark:text-primary-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                </svg>
            </div>

            <div class="flex-1 min-w-0">
                <h2 class="text-sm font-semibold text-gray-800 dark:text-gray-100">
                    Display configuration
                </h2>
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    Configure wall display columns, ticker speed, and public URL
                </p>
            </div>

            <svg class="flex-shrink-0 w-5 h-5 text-gray-400 dark:text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
            </svg>
        </a>

        {{-- ── Machine table ───────────────────────────────────────────────────── --}}
        <div class="rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                    <thead class="bg-gray-50 dark:bg-gray-900/40">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Machine</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Max RPM</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Max Speed</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Max Blower</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Die Head</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Mode</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Status</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        @forelse ($machines as $machine)
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                                <td class="px-4 py-3 text-sm font-medium text-gray-900 dark:text-gray-100 whitespace-nowrap">
                                    {{ $machine->machine_number }}
                                </td>
                                <td class="px-4 py-3 text-sm text-gray-500 dark:text-gray-400 whitespace-nowrap">
                                    {{ $machine->max_rpm }}
                                </td>
                                <td class="px-4 py-3 text-sm text-gray-500 dark:text-gray-400 whitespace-nowrap">
                                    {{ $machine->max_line_speed }}
                                </td>
                                <td class="px-4 py-3 text-sm text-gray-500 dark:text-gray-400 whitespace-nowrap">
                                    {{ $machine->max_blower_hz }}
                                </td>
                                <td class="px-4 py-3 text-sm text-gray-500 dark:text-gray-400 whitespace-nowrap">
                                    {{ $machine->die_head_size }}
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    @if ($machine->input_mode === 'iot')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold
                                                     bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-400">
                                            IoT
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold
                                                     bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-400">
                                            Manual
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    @if ($machine->is_active)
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
                                    <div class="inline-flex items-center gap-2">
                                        <a
                                            href="{{ route('setting.heater', $machine) }}"
                                            class="inline-flex items-center px-3 py-1.5 rounded-md text-xs font-medium
                                                   border border-gray-300 dark:border-gray-600
                                                   text-gray-700 dark:text-gray-300
                                                   hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors"
                                        >
                                            Heater
                                        </a>

                                        <a
                                            href="{{ route('setting.iot', $machine) }}"
                                            class="inline-flex items-center px-3 py-1.5 rounded-md text-xs font-medium
                                                   border border-gray-300 dark:border-gray-600
                                                   text-gray-700 dark:text-gray-300
                                                   hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors"
                                        >
                                            IoT
                                        </a>

                                        <button
                                            type="button"
                                            @click="openEdit({{ $machine->id }}, @js([
                                                'machine_number' => $machine->machine_number,
                                                'max_rpm'        => $machine->max_rpm,
                                                'max_line_speed' => $machine->max_line_speed,
                                                'max_blower_hz'  => $machine->max_blower_hz,
                                                'die_head_size'  => $machine->die_head_size,
                                                'input_mode'     => $machine->input_mode,
                                                'target_output_per_shift' => $machine->target_output_per_shift,
                                                'target_yield'            => $machine->target_yield,
                                            ]))"
                                            class="inline-flex items-center px-3 py-1.5 rounded-md text-xs font-medium
                                                   border border-gray-300 dark:border-gray-600
                                                   text-gray-700 dark:text-gray-300
                                                   hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors"
                                        >
                                            Edit
                                        </button>

                                        <form
                                            method="POST"
                                            action="{{ route('setting.toggle', $machine) }}"
                                            @if ($machine->is_active)
                                                onsubmit="return confirm('Deactivate machine {{ $machine->machine_number }}?')"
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
                                                {{ $machine->is_active ? 'Deactivate' : 'Activate' }}
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-4 py-10 text-center text-sm text-gray-500 dark:text-gray-400">
                                    No machines found
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- ── Pagination ──────────────────────────────────────────────────────── --}}
        <div class="mt-4">
            {{ $machines->links() }}
        </div>

        {{-- ── Add machine modal ───────────────────────────────────────────────── --}}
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
                <h2 class="text-base font-semibold text-gray-900 dark:text-gray-100 mb-4">Add machine</h2>

                <form method="POST" action="{{ route('setting.store') }}">
                    @csrf
                    <input type="hidden" name="_form" value="add">

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
                        <div class="sm:col-span-2">
                            <label for="add_machine_number" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                Machine number
                            </label>
                            <input
                                type="text"
                                id="add_machine_number"
                                name="machine_number"
                                placeholder="e.g. A3, B2, C6"
                                class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100
                                       shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm"
                            >
                        </div>

                        <div>
                            <label for="add_max_rpm" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                Max RPM
                            </label>
                            <input
                                type="number"
                                id="add_max_rpm"
                                name="max_rpm"
                                min="0"
                                step="any"
                                class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100
                                       shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm"
                            >
                        </div>

                        <div>
                            <label for="add_max_line_speed" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                Max line speed
                            </label>
                            <input
                                type="number"
                                id="add_max_line_speed"
                                name="max_line_speed"
                                min="0"
                                step="any"
                                class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100
                                       shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm"
                            >
                        </div>

                        <div>
                            <label for="add_max_blower_hz" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                Max blower (Hz)
                            </label>
                            <input
                                type="number"
                                id="add_max_blower_hz"
                                name="max_blower_hz"
                                min="0"
                                step="any"
                                class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100
                                       shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm"
                            >
                        </div>

                        <div>
                            <label for="add_die_head_size" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                Die head size (mm)
                            </label>
                            <input
                                type="number"
                                id="add_die_head_size"
                                name="die_head_size"
                                min="0"
                                step="any"
                                class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100
                                       shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm"
                            >
                        </div>

                        <div class="sm:col-span-2">
                            <label for="add_input_mode" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                Input mode
                            </label>
                            <select
                                id="add_input_mode"
                                name="input_mode"
                                class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100
                                       shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm"
                            >
                                <option value="manual">Manual input</option>
                                <option value="iot">IoT sensor</option>
                            </select>
                        </div>
                    </div>

                    <div class="mt-4 pt-4 border-t border-gray-200 dark:border-gray-700">
                        <h4 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-3">
                            Target Produksi
                        </h4>

                        <div class="mb-3">
                            <label for="add_target_output_per_shift" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                Target Output per Shift (kg)
                            </label>
                            <input
                                type="number"
                                id="add_target_output_per_shift"
                                name="target_output_per_shift"
                                step="0.1"
                                min="0"
                                placeholder="Kosongkan jika belum ditentukan"
                                class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100
                                       shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm"
                            >
                        </div>

                        <div>
                            <label for="add_target_yield" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                Target Yield
                            </label>
                            <input
                                type="number"
                                id="add_target_yield"
                                name="target_yield"
                                step="0.001"
                                min="0"
                                placeholder="Kosongkan jika belum ditentukan"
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
                            Save changes
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- ── Edit machine modal ──────────────────────────────────────────────── --}}
        <div
            x-show="showEditModal"
            x-transition
            class="fixed inset-0 z-40 flex items-center justify-center p-4 bg-black/50"
            style="display: none"
        >
            <div
                @click.outside="closeEdit()"
                class="w-full max-w-lg rounded-lg bg-white dark:bg-gray-800 shadow-lg p-5 max-h-[90vh] overflow-y-auto"
            >
                <h2 class="text-base font-semibold text-gray-900 dark:text-gray-100 mb-4">Edit machine</h2>

                <form method="POST" :action="`{{ url('/settings') }}/${editId}`">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="_form" value="edit">
                    <input type="hidden" name="machine_id" :value="editId">

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
                        <div class="sm:col-span-2">
                            <label for="edit_machine_number" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                Machine number
                            </label>
                            <input
                                type="text"
                                id="edit_machine_number"
                                name="machine_number"
                                x-bind:value="editData.machine_number"
                                class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100
                                       shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm"
                            >
                        </div>

                        <div>
                            <label for="edit_max_rpm" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                Max RPM
                            </label>
                            <input
                                type="number"
                                id="edit_max_rpm"
                                name="max_rpm"
                                min="0"
                                step="any"
                                x-bind:value="editData.max_rpm"
                                class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100
                                       shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm"
                            >
                        </div>

                        <div>
                            <label for="edit_max_line_speed" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                Max line speed
                            </label>
                            <input
                                type="number"
                                id="edit_max_line_speed"
                                name="max_line_speed"
                                min="0"
                                step="any"
                                x-bind:value="editData.max_line_speed"
                                class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100
                                       shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm"
                            >
                        </div>

                        <div>
                            <label for="edit_max_blower_hz" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                Max blower (Hz)
                            </label>
                            <input
                                type="number"
                                id="edit_max_blower_hz"
                                name="max_blower_hz"
                                min="0"
                                step="any"
                                x-bind:value="editData.max_blower_hz"
                                class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100
                                       shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm"
                            >
                        </div>

                        <div>
                            <label for="edit_die_head_size" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                Die head size (mm)
                            </label>
                            <input
                                type="number"
                                id="edit_die_head_size"
                                name="die_head_size"
                                min="0"
                                step="any"
                                x-bind:value="editData.die_head_size"
                                class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100
                                       shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm"
                            >
                        </div>

                        <div class="sm:col-span-2">
                            <label for="edit_input_mode" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                Input mode
                            </label>
                            <select
                                id="edit_input_mode"
                                name="input_mode"
                                x-bind:value="editData.input_mode"
                                class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100
                                       shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm"
                            >
                                <option value="manual">Manual input</option>
                                <option value="iot">IoT sensor</option>
                            </select>
                        </div>
                    </div>

                    <div class="mt-4 pt-4 border-t border-gray-200 dark:border-gray-700">
                        <h4 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-3">
                            Target Produksi
                        </h4>

                        <div class="mb-3">
                            <label for="edit_target_output_per_shift" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                Target Output per Shift (kg)
                            </label>
                            <input
                                type="number"
                                id="edit_target_output_per_shift"
                                name="target_output_per_shift"
                                step="0.1"
                                min="0"
                                placeholder="Kosongkan jika belum ditentukan"
                                x-bind:value="editData.target_output_per_shift"
                                class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100
                                       shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm"
                            >
                        </div>

                        <div>
                            <label for="edit_target_yield" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                Target Yield
                            </label>
                            <input
                                type="number"
                                id="edit_target_yield"
                                name="target_yield"
                                step="0.001"
                                min="0"
                                placeholder="Kosongkan jika belum ditentukan"
                                x-bind:value="editData.target_yield"
                                class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100
                                       shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm"
                            >
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-3">
                        <button
                            type="button"
                            @click="closeEdit()"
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
                            Save changes
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('settingPage', () => ({
                showAddModal: @json($errors->any() && old('_form') === 'add'),
                showEditModal: @json($errors->any() && old('_form') === 'edit'),
                editId: @json(old('_form') === 'edit' ? old('machine_id') : null),
                editData: {
                    machine_number: @json(old('_form') === 'edit' ? old('machine_number', '') : ''),
                    max_rpm: @json(old('_form') === 'edit' ? old('max_rpm', '') : ''),
                    max_line_speed: @json(old('_form') === 'edit' ? old('max_line_speed', '') : ''),
                    max_blower_hz: @json(old('_form') === 'edit' ? old('max_blower_hz', '') : ''),
                    die_head_size: @json(old('_form') === 'edit' ? old('die_head_size', '') : ''),
                    input_mode: @json(old('_form') === 'edit' ? old('input_mode', '') : ''),
                    target_output_per_shift: @json(old('_form') === 'edit' ? old('target_output_per_shift', '') : ''),
                    target_yield: @json(old('_form') === 'edit' ? old('target_yield', '') : ''),
                },

                openAdd() {
                    this.showAddModal = true;
                },
                closeAdd() {
                    this.showAddModal = false;
                },
                openEdit(id, data) {
                    this.editId = id;
                    this.editData = data;
                    this.showEditModal = true;
                },
                closeEdit() {
                    this.showEditModal = false;
                },
            }));
        });
    </script>

@endsection
