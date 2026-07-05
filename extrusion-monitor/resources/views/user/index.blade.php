@extends('layouts.app')

@section('title', 'Users')

@section('content')

    <div
        x-data="userPage()"
        x-init="
            if (@json(old('_form'))) {
                if (old('_form') === 'add') showAddModal = true;
                if (old('_form') === 'edit') showEditModal = true;
                if (old('_form') === 'reset') showResetModal = true;
            }
        "
    >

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

        {{-- ── Flash error ─────────────────────────────────────────────────────── --}}
        @if (session('error'))
            <div
                x-data="{ show: true }"
                x-init="setTimeout(() => show = false, 3000)"
                x-show="show"
                x-transition
                class="mb-4 rounded-md border border-red-200 dark:border-red-800
                       bg-red-50 dark:bg-red-900/30 px-4 py-3 text-sm text-red-700 dark:text-red-400"
            >
                {{ session('error') }}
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
            <h1 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Users</h1>
            <button
                type="button"
                @click="showAddModal = true"
                class="inline-flex items-center px-4 py-2 rounded-md text-sm font-medium text-white
                       bg-primary-700 hover:bg-primary-800 dark:bg-primary-600 dark:hover:bg-primary-700
                       focus:outline-none focus:ring-2 focus:ring-primary-500 transition-colors"
            >
                Add user
            </button>
        </div>

        {{-- ── User table ──────────────────────────────────────────────────────── --}}
        <div class="rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                    <thead class="bg-gray-50 dark:bg-gray-900/40">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Name</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Operator No.</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Role</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Position</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Status</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        @forelse ($users as $user)
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                                <td class="px-4 py-3 text-sm font-medium text-gray-900 dark:text-gray-100 whitespace-nowrap">
                                    {{ $user->name }}
                                </td>
                                <td class="px-4 py-3 text-sm text-gray-500 dark:text-gray-400 whitespace-nowrap">
                                    {{ $user->operator_number }}
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    @if ($user->role === 'admin')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold
                                                     bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-400">
                                            Engineer (Admin)
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold
                                                     bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-400">
                                            Operator
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-sm text-gray-500 dark:text-gray-400 whitespace-nowrap">
                                    {{ $user->position }}
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    @if ($user->is_active)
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
                                        <button
                                            type="button"
                                            @click="openEdit({{ $user->id }}, @js([
                                                'name'            => $user->name,
                                                'operator_number' => $user->operator_number,
                                                'role'            => $user->role,
                                                'position'        => $user->position,
                                                'department'      => $user->department,
                                            ]))"
                                            class="inline-flex items-center px-3 py-1.5 rounded-md text-xs font-medium
                                                   border border-gray-300 dark:border-gray-600
                                                   text-gray-700 dark:text-gray-300
                                                   hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors"
                                        >
                                            Edit
                                        </button>

                                        <button
                                            type="button"
                                            @click="openReset({{ $user->id }}, @js($user->name))"
                                            class="inline-flex items-center px-3 py-1.5 rounded-md text-xs font-medium
                                                   border border-gray-300 dark:border-gray-600
                                                   text-gray-700 dark:text-gray-300
                                                   hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors"
                                        >
                                            Reset password
                                        </button>

                                        <form
                                            method="POST"
                                            action="{{ route('user.toggle', $user) }}"
                                            @if ($user->is_active)
                                                onsubmit="return confirm('Deactivate {{ $user->name }}?')"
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
                                                {{ $user->is_active ? 'Deactivate' : 'Activate' }}
                                            </button>
                                        </form>

                                        <form
                                            method="POST"
                                            action="{{ route('user.destroy', $user) }}"
                                            onsubmit="return confirm('Delete user {{ $user->name }}? This cannot be undone.')"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button
                                                type="submit"
                                                class="inline-flex items-center px-3 py-1.5 rounded-md text-xs font-medium
                                                       border border-red-300 dark:border-red-800
                                                       text-red-600 dark:text-red-400
                                                       hover:bg-red-50 dark:hover:bg-red-900/30 transition-colors"
                                            >
                                                Delete
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-10 text-center text-sm text-gray-500 dark:text-gray-400">
                                    No users found
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- ── Pagination ──────────────────────────────────────────────────────── --}}
        <div class="mt-4">
            {{ $users->links() }}
        </div>

        {{-- ── Add user modal ──────────────────────────────────────────────────── --}}
        <div
            x-show="showAddModal"
            x-transition
            class="fixed inset-0 z-40 flex items-center justify-center p-4 bg-black/50"
            style="display: none"
        >
            <div
                @click.outside="closeAll()"
                class="w-full max-w-lg rounded-lg bg-white dark:bg-gray-800 shadow-lg p-5 max-h-[90vh] overflow-y-auto"
            >
                <h2 class="text-base font-semibold text-gray-900 dark:text-gray-100 mb-4">Add user</h2>

                <form method="POST" action="{{ route('user.store') }}">
                    @csrf
                    <input type="hidden" name="_form" value="add">

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
                        <div class="sm:col-span-2">
                            <label for="add_name" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                Full name
                            </label>
                            <input
                                type="text"
                                id="add_name"
                                name="name"
                                value="{{ old('_form') === 'add' ? old('name') : '' }}"
                                placeholder="Enter full name"
                                class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100
                                       shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm"
                            >
                        </div>

                        <div>
                            <label for="add_operator_number" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                Operator number
                            </label>
                            <input
                                type="text"
                                id="add_operator_number"
                                name="operator_number"
                                value="{{ old('_form') === 'add' ? old('operator_number') : '' }}"
                                placeholder="e.g. 03948, 04065"
                                class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100
                                       shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm"
                            >
                        </div>

                        <div>
                            <label for="add_role" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                Role
                            </label>
                            <select
                                id="add_role"
                                name="role"
                                class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100
                                       shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm"
                            >
                                <option value="operator" {{ old('role') === 'operator' ? 'selected' : '' }}>Operator</option>
                                <option value="admin" {{ old('role') === 'admin' ? 'selected' : '' }}>Engineer (Admin)</option>
                            </select>
                        </div>

                        <div>
                            <label for="add_position" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                Position
                            </label>
                            <select
                                id="add_position"
                                name="position"
                                class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100
                                       shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm"
                            >
                                <option value="">Select position</option>
                                @foreach (['Engineer', 'Supervisor', 'Assistant Supervisor', 'Operator Mix Material', 'Operator'] as $position)
                                    <option value="{{ $position }}" {{ old('position') === $position ? 'selected' : '' }}>{{ $position }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="add_department" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                Department
                            </label>
                            <select
                                id="add_department"
                                name="department"
                                class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100
                                       shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm"
                            >
                                <option value="">—</option>
                                @foreach (['Engineering', 'Extrusion 1', 'Extrusion 2 & 3'] as $department)
                                    <option value="{{ $department }}" {{ old('department') === $department ? 'selected' : '' }}>{{ $department }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="add_password" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                Password
                            </label>
                            <input
                                type="password"
                                id="add_password"
                                name="password"
                                placeholder="Min. 6 characters (default: ext123)"
                                class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100
                                       shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm"
                            >
                        </div>

                        <div>
                            <label for="add_password_confirmation" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                Confirm password
                            </label>
                            <input
                                type="password"
                                id="add_password_confirmation"
                                name="password_confirmation"
                                placeholder="Re-enter password"
                                class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100
                                       shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm"
                            >
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-3">
                        <button
                            type="button"
                            @click="closeAll()"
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

        {{-- ── Edit user modal ─────────────────────────────────────────────────── --}}
        <div
            x-show="showEditModal"
            x-transition
            class="fixed inset-0 z-40 flex items-center justify-center p-4 bg-black/50"
            style="display: none"
        >
            <div
                @click.outside="closeAll()"
                class="w-full max-w-lg rounded-lg bg-white dark:bg-gray-800 shadow-lg p-5 max-h-[90vh] overflow-y-auto"
            >
                <h2 class="text-base font-semibold text-gray-900 dark:text-gray-100 mb-4">Edit user</h2>

                <form method="POST" :action="`{{ url('/users') }}/${editId}`">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="_form" value="edit">
                    <input type="hidden" name="user_id" :value="editId">

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
                        <div class="sm:col-span-2">
                            <label for="edit_name" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                Full name
                            </label>
                            <input
                                type="text"
                                id="edit_name"
                                name="name"
                                x-bind:value="editData.name"
                                class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100
                                       shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm"
                            >
                        </div>

                        <div>
                            <label for="edit_operator_number" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                Operator number
                            </label>
                            <input
                                type="text"
                                id="edit_operator_number"
                                name="operator_number"
                                x-bind:value="editData.operator_number"
                                class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100
                                       shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm"
                            >
                        </div>

                        <div>
                            <label for="edit_role" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                Role
                            </label>
                            <select
                                id="edit_role"
                                name="role"
                                x-bind:value="editData.role"
                                class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100
                                       shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm"
                            >
                                <option value="operator">Operator</option>
                                <option value="admin">Engineer (Admin)</option>
                            </select>
                        </div>

                        <div>
                            <label for="edit_position" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                Position
                            </label>
                            <select
                                id="edit_position"
                                name="position"
                                x-bind:value="editData.position"
                                class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100
                                       shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm"
                            >
                                <option value="">Select position</option>
                                @foreach (['Engineer', 'Supervisor', 'Assistant Supervisor', 'Operator Mix Material', 'Operator'] as $position)
                                    <option value="{{ $position }}">{{ $position }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="edit_department" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                Department
                            </label>
                            <select
                                id="edit_department"
                                name="department"
                                x-bind:value="editData.department"
                                class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100
                                       shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm"
                            >
                                <option value="">—</option>
                                @foreach (['Engineering', 'Extrusion 1', 'Extrusion 2 & 3'] as $department)
                                    <option value="{{ $department }}">{{ $department }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-3">
                        <button
                            type="button"
                            @click="closeAll()"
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

        {{-- ── Reset password modal ────────────────────────────────────────────── --}}
        <div
            x-show="showResetModal"
            x-transition
            class="fixed inset-0 z-40 flex items-center justify-center p-4 bg-black/50"
            style="display: none"
        >
            <div
                @click.outside="closeAll()"
                class="w-full max-w-md rounded-lg bg-white dark:bg-gray-800 shadow-lg p-5"
            >
                <h2 class="text-base font-semibold text-gray-900 dark:text-gray-100 mb-4">
                    Reset password — <span x-text="resetUserName"></span>
                </h2>

                <form method="POST" :action="`{{ url('/users') }}/${resetUserId}/reset-password`">
                    @csrf
                    <input type="hidden" name="_form" value="reset">
                    <input type="hidden" name="reset_user_id" :value="resetUserId">
                    <input type="hidden" name="reset_user_name" :value="resetUserName">

                    <div class="mb-4">
                        <label for="reset_password" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                            New password
                        </label>
                        <input
                            type="password"
                            id="reset_password"
                            name="password"
                            placeholder="Min. 6 characters"
                            class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100
                                   shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm"
                        >
                    </div>

                    <div class="mb-4">
                        <label for="reset_password_confirmation" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                            Confirm password
                        </label>
                        <input
                            type="password"
                            id="reset_password_confirmation"
                            name="password_confirmation"
                            placeholder="Re-enter password"
                            class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100
                                   shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm"
                        >
                    </div>

                    <div class="flex items-center justify-end gap-3">
                        <button
                            type="button"
                            @click="closeAll()"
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
                            Reset password
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('userPage', () => ({
                showAddModal: false,
                showEditModal: false,
                showResetModal: false,

                editId: @json(old('_form') === 'edit' ? old('user_id') : null),
                editData: {
                    name: @json(old('_form') === 'edit' ? old('name', '') : ''),
                    operator_number: @json(old('_form') === 'edit' ? old('operator_number', '') : ''),
                    role: @json(old('_form') === 'edit' ? old('role', '') : ''),
                    position: @json(old('_form') === 'edit' ? old('position', '') : ''),
                    department: @json(old('_form') === 'edit' ? old('department', '') : ''),
                },

                resetUserId: @json(old('_form') === 'reset' ? old('reset_user_id') : null),
                resetUserName: @json(old('_form') === 'reset' ? old('reset_user_name', '') : ''),

                openEdit(id, data) {
                    this.editId = id;
                    this.editData = data;
                    this.showEditModal = true;
                },
                openReset(id, name) {
                    this.resetUserId = id;
                    this.resetUserName = name;
                    this.showResetModal = true;
                },
                closeAll() {
                    this.showAddModal = false;
                    this.showEditModal = false;
                    this.showResetModal = false;
                },
            }));
        });
    </script>

@endsection
