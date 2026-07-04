@extends('layouts.app')

@section('title', 'IoT Tokens — ' . $machine->machine_number)

@section('content')

    <div x-data="iotPage()">

        {{-- ── Breadcrumb ──────────────────────────────────────────────────────── --}}
        <nav class="mb-4 text-sm text-gray-500 dark:text-gray-400">
            <a href="{{ route('settings') }}" class="hover:text-primary-700 dark:hover:text-primary-400 transition-colors">
                Settings
            </a>
            <span class="mx-1.5">/</span>
            <span>{{ $machine->machine_number }}</span>
            <span class="mx-1.5">/</span>
            <span class="text-gray-800 dark:text-gray-200 font-medium">IoT Tokens</span>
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

        {{-- ── One-time plain token box ────────────────────────────────────────── --}}
        @if (session('plain_token'))
            <div
                x-show="showTokenBox"
                class="mb-4 rounded-md border border-amber-200 dark:border-amber-800
                       bg-amber-50 dark:bg-amber-900/30 px-4 py-4"
            >
                <div class="flex items-start justify-between gap-3">
                    <div class="flex-1">
                        <p class="text-sm font-semibold text-amber-800 dark:text-amber-300">
                            Token generated — copy it now, it will not be shown again
                        </p>
                        <div class="mt-2 flex items-center gap-2">
                            <code class="flex-1 block rounded-md bg-white dark:bg-gray-900 border border-amber-200 dark:border-amber-800
                                         px-3 py-2 text-sm font-mono text-gray-900 dark:text-gray-100 break-all">
                                {{ session('plain_token') }}
                            </code>
                            <button
                                type="button"
                                @click="copyToken('{{ session('plain_token') }}')"
                                class="inline-flex items-center px-3 py-2 rounded-md text-xs font-medium text-white
                                       bg-primary-700 hover:bg-primary-800 dark:bg-primary-600 dark:hover:bg-primary-700
                                       focus:outline-none focus:ring-2 focus:ring-primary-500 transition-colors whitespace-nowrap"
                            >
                                <span x-show="!copiedToken">Copy</span>
                                <span x-show="copiedToken">Copied!</span>
                            </button>
                        </div>
                    </div>
                    <button
                        type="button"
                        @click="showTokenBox = false"
                        class="text-amber-500 hover:text-amber-700 dark:text-amber-400 dark:hover:text-amber-200 transition-colors"
                    >
                        &times;
                    </button>
                </div>
            </div>
        @endif

        {{-- ── Page header ─────────────────────────────────────────────────────── --}}
        <div class="flex items-center justify-between mb-6">
            <h1 class="text-lg font-semibold text-gray-900 dark:text-gray-100">
                IoT tokens — {{ $machine->machine_number }}
            </h1>
            <button
                type="button"
                @click="showAddModal = true"
                class="inline-flex items-center px-4 py-2 rounded-md text-sm font-medium text-white
                       bg-primary-700 hover:bg-primary-800 dark:bg-primary-600 dark:hover:bg-primary-700
                       focus:outline-none focus:ring-2 focus:ring-primary-500 transition-colors"
            >
                Generate token
            </button>
        </div>

        {{-- ── Device tokens table ─────────────────────────────────────────────── --}}
        <div class="rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                    <thead class="bg-gray-50 dark:bg-gray-900/40">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Name</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Created</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Last Used</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Status</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        @forelse ($machine->deviceTokens as $token)
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                                <td class="px-4 py-3 text-sm font-medium text-gray-900 dark:text-gray-100 whitespace-nowrap">
                                    {{ $token->name }}
                                </td>
                                <td class="px-4 py-3 text-sm text-gray-500 dark:text-gray-400 whitespace-nowrap">
                                    {{ $token->created_at?->diffForHumans() }}
                                </td>
                                <td class="px-4 py-3 text-sm text-gray-500 dark:text-gray-400 whitespace-nowrap">
                                    {{ $token->last_used_at?->diffForHumans() ?? 'Never' }}
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    @if ($token->is_active)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold
                                                     bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-400">
                                            Active
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold
                                                     bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-400">
                                            Revoked
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    @if ($token->is_active)
                                        <form
                                            method="POST"
                                            action="{{ route('setting.iot.revoke', $token) }}"
                                            onsubmit="return confirm('Revoke token {{ $token->name }}? The device using it will lose access.')"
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
                                                Revoke
                                            </button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-10 text-center text-sm text-gray-500 dark:text-gray-400">
                                    No tokens generated yet
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- ── Generate token modal ────────────────────────────────────────────── --}}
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
                <h2 class="text-base font-semibold text-gray-900 dark:text-gray-100 mb-4">Generate token</h2>

                <form method="POST" action="{{ route('setting.iot.store', $machine) }}">
                    @csrf

                    <div class="mb-4">
                        <label for="add_name" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                            Token name
                        </label>
                        <input
                            type="text"
                            id="add_name"
                            name="name"
                            placeholder="e.g. ESP32 A3"
                            class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100
                                   shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm"
                        >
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
            Alpine.data('iotPage', () => ({
                showAddModal: @json($errors->any()),
                showTokenBox: @json((bool) session('plain_token')),
                copiedToken: false,

                closeAdd() {
                    this.showAddModal = false;
                },
                copyToken(token) {
                    navigator.clipboard.writeText(token);
                    this.copiedToken = true;
                    setTimeout(() => this.copiedToken = false, 2000);
                },
            }));
        });
    </script>

@endsection
