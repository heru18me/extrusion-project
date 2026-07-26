@extends('layouts.app')

@section('title', 'Display configuration')

@section('content')

    <div class="max-w-2xl">

        @if (session('success'))
            <div class="mb-4 rounded-md border border-green-200 dark:border-green-800
                        bg-green-50 dark:bg-green-900/30 px-4 py-3 text-sm text-green-700 dark:text-green-400">
                {{ session('success') }}
            </div>
        @endif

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

        <form method="POST" action="{{ route('settings.display.update') }}" class="space-y-6">
            @csrf

            {{-- ── Grid settings ──────────────────────────────────────────────── --}}
            <div class="rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 shadow-sm p-5">
                <h2 class="text-sm font-semibold text-gray-800 dark:text-gray-100 mb-4">Grid settings</h2>

                <div class="mb-5">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Grid columns
                    </label>
                    <div class="flex gap-5">
                        @foreach ([2, 3, 4] as $option)
                            <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300 cursor-pointer">
                                <input
                                    type="radio"
                                    name="columns"
                                    value="{{ $option }}"
                                    {{ (int) old('columns', $settings->columns) === $option ? 'checked' : '' }}
                                    class="w-4 h-4 text-primary-600 border-gray-300 dark:border-gray-600
                                           focus:ring-primary-500 dark:bg-gray-900"
                                >
                                {{ $option }}
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="mb-5">
                    <label for="interval_seconds" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                        Slide interval (seconds)
                    </label>
                    <input
                        type="number"
                        id="interval_seconds"
                        name="interval_seconds"
                        min="5"
                        max="60"
                        value="{{ old('interval_seconds', $settings->interval_seconds) }}"
                        class="w-32 rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100
                               shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm"
                    >
                </div>

                <label class="flex items-center gap-3 cursor-pointer w-fit mb-5">
                    <input type="hidden" name="auto_slide" value="0">
                    <input
                        type="checkbox"
                        name="auto_slide"
                        value="1"
                        {{ old('auto_slide', $settings->auto_slide) ? 'checked' : '' }}
                        class="w-4 h-4 rounded text-primary-600 border-gray-300 dark:border-gray-600
                               focus:ring-primary-500 dark:bg-gray-900"
                    >
                    <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Auto slide</span>
                </label>

                <div>
                    <label for="ticker_speed" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                        Ticker speed (seconds)
                    </label>
                    <input
                        type="number"
                        id="ticker_speed"
                        name="ticker_speed"
                        min="30"
                        max="600"
                        step="10"
                        value="{{ old('ticker_speed', $settings->ticker_speed) }}"
                        class="w-32 rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100
                               shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm"
                    >
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                        Higher = slower. Recommended: 120–300 seconds.
                    </p>
                </div>
            </div>

            {{-- ── Public access ───────────────────────────────────────────────── --}}
            <div
                x-data="{
                    isPublic: {{ old('is_public', $settings->is_public) ? 'true' : 'false' }},
                    copied: false,
                    copyUrl() {
                        navigator.clipboard.writeText(this.$refs.displayUrl.value);
                        this.copied = true;
                        setTimeout(() => this.copied = false, 2000);
                    }
                }"
                class="rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 shadow-sm p-5"
            >
                <h2 class="text-sm font-semibold text-gray-800 dark:text-gray-100 mb-4">Public access</h2>

                <label class="flex items-center gap-3 cursor-pointer w-fit mb-3">
                    <input type="hidden" name="is_public" value="0">
                    <input
                        type="checkbox"
                        name="is_public"
                        value="1"
                        x-model="isPublic"
                        class="w-4 h-4 rounded text-primary-600 border-gray-300 dark:border-gray-600
                               focus:ring-primary-500 dark:bg-gray-900"
                    >
                    <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Public access</span>
                </label>

                <p x-show="!isPublic" class="text-xs text-amber-600 dark:text-amber-400 mb-4" style="display: none">
                    Disabling public access will invalidate the current URL
                </p>

                @if ($settings->is_public && $settings->public_token)
                    <div class="mb-4">
                        <div class="flex gap-2">
                            <input
                                type="text"
                                readonly
                                x-ref="displayUrl"
                                value="{{ url('/display/' . $settings->public_token) }}"
                                class="flex-1 rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900
                                       dark:text-gray-100 shadow-sm text-sm"
                            >
                            <button
                                type="button"
                                @click="copyUrl()"
                                class="px-3 py-2 rounded-md text-sm font-medium
                                       bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-200
                                       hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors"
                            >
                                Copy URL
                            </button>
                        </div>
                        <p x-show="copied" class="text-xs text-green-600 dark:text-green-400 mt-1" style="display: none">
                            URL copied to clipboard
                        </p>
                    </div>
                @endif

                <button
                    type="submit"
                    name="regenerate_token"
                    value="1"
                    class="px-4 py-2 rounded-md text-sm font-medium
                           bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-200
                           hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors"
                >
                    Generate display URL
                </button>
            </div>

            <div>
                <button
                    type="submit"
                    class="px-5 py-2.5 rounded-md text-sm font-semibold text-white
                           bg-primary-600 hover:bg-primary-700
                           focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2
                           dark:focus:ring-offset-gray-900 transition-colors"
                >
                    Save changes
                </button>
            </div>

        </form>

    </div>

@endsection
