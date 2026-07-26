@extends('layouts.app')

@section('title', 'Live preview')

@section('content')

    @if ($settings->is_public && $settings->public_token)

        @php $displayUrl = url('/display/' . $settings->public_token); @endphp

        <div
            x-data="livePreview({
                columns: {{ $settings->columns }},
                intervalSeconds: {{ $settings->interval_seconds }},
                autoSlide: @js($settings->auto_slide),
                isPublic: @js($settings->is_public),
                tickerSpeed: {{ $settings->ticker_speed }},
                displayUrl: @js($displayUrl)
            })"
        >
            <iframe
                src="/display/{{ $settings->public_token }}"
                class="w-full rounded-lg border-0"
                style="height: calc(100vh - 120px);"
                title="Wall display preview"
            ></iframe>

            <div class="mt-4 flex items-center gap-3">
                <a
                    href="{{ $displayUrl }}"
                    target="_blank"
                    class="px-4 py-2 rounded-md text-sm font-semibold text-white
                           bg-primary-600 hover:bg-primary-700
                           focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2
                           dark:focus:ring-offset-gray-900 transition-colors"
                >
                    Open fullscreen
                </a>
                <button
                    type="button"
                    @click="copyUrl()"
                    class="px-4 py-2 rounded-md text-sm font-medium
                           bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-200
                           hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors"
                >
                    Copy URL
                </button>
                <span x-show="copied" class="text-xs text-green-600 dark:text-green-400" style="display: none">
                    URL copied to clipboard
                </span>
            </div>

            <p class="mt-3 text-xs text-gray-500 dark:text-gray-400">
                This URL is currently active on the wall display
            </p>

            {{-- ── Quick settings bar ─────────────────────────────────────────── --}}
            <div class="mt-4 pt-4 border-t border-gray-200 dark:border-gray-700
                        flex flex-wrap items-center gap-x-5 gap-y-2
                        text-xs text-gray-500 dark:text-gray-400">

                <div class="flex items-center gap-1.5">
                    <span>Columns:</span>
                    <select
                        x-model.number="columns"
                        @change="updateSettings()"
                        class="rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100
                               shadow-sm focus:border-primary-500 focus:ring-primary-500 text-xs py-1"
                    >
                        <option value="2">2</option>
                        <option value="3">3</option>
                        <option value="4">4</option>
                    </select>
                </div>

                <div class="flex items-center gap-1.5">
                    <span>Slide every:</span>
                    <select
                        x-model.number="intervalSeconds"
                        @change="updateSettings()"
                        class="rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100
                               shadow-sm focus:border-primary-500 focus:ring-primary-500 text-xs py-1"
                    >
                        <option value="5">5 seconds</option>
                        <option value="10">10 seconds</option>
                        <option value="15">15 seconds</option>
                        <option value="20">20 seconds</option>
                        <option value="30">30 seconds</option>
                        <option value="60">1 minute</option>
                    </select>
                </div>

                <label class="flex items-center gap-1.5 cursor-pointer">
                    <span>Auto slide:</span>
                    <input
                        type="checkbox"
                        x-model="autoSlide"
                        @change="updateSettings()"
                        class="w-4 h-4 rounded text-primary-600 border-gray-300 dark:border-gray-600
                               focus:ring-primary-500 dark:bg-gray-800"
                    >
                </label>

                <div class="flex items-center gap-1.5">
                    <span>Ticker speed (seconds):</span>
                    <input
                        type="number"
                        x-model.number="tickerSpeed"
                        @change="updateSettings()"
                        min="30"
                        max="600"
                        step="10"
                        class="w-20 rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100
                               shadow-sm focus:border-primary-500 focus:ring-primary-500 text-xs py-1"
                    >
                </div>

                <span x-show="saved" class="text-green-600 dark:text-green-400" style="display: none">
                    Saved
                </span>

                <a
                    href="{{ route('settings.display') }}"
                    class="ml-auto text-primary-600 dark:text-primary-400 hover:underline"
                >
                    More settings &rarr;
                </a>
            </div>
        </div>

        <script>
            document.addEventListener('alpine:init', () => {
                Alpine.data('livePreview', (initial) => ({
                    columns: initial.columns,
                    intervalSeconds: initial.intervalSeconds,
                    autoSlide: initial.autoSlide,
                    isPublic: initial.isPublic,
                    tickerSpeed: initial.tickerSpeed,
                    displayUrl: initial.displayUrl,
                    copied: false,
                    saved: false,

                    copyUrl() {
                        navigator.clipboard.writeText(this.displayUrl);
                        this.copied = true;
                        setTimeout(() => this.copied = false, 2000);
                    },

                    async updateSettings() {
                        const csrfToken = document.querySelector('meta[name=csrf-token]').content;

                        const response = await fetch('{{ route('settings.display.update') }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                            },
                            body: JSON.stringify({
                                columns: this.columns,
                                interval_seconds: this.intervalSeconds,
                                auto_slide: this.autoSlide,
                                is_public: this.isPublic,
                                ticker_speed: this.tickerSpeed,
                            }),
                        });

                        if (response.ok) {
                            document.querySelector('iframe').src += '';
                            this.saved = true;
                            setTimeout(() => this.saved = false, 2000);
                        }
                    },
                }));
            });
        </script>

    @else

        <div class="flex items-center justify-center" style="min-height: calc(100vh - 200px);">
            <div class="max-w-sm w-full rounded-lg border border-gray-200 dark:border-gray-700
                        bg-white dark:bg-gray-800 shadow-sm p-8 text-center">

                <div class="mx-auto mb-4 flex items-center justify-center w-12 h-12 rounded-full
                            bg-gray-100 dark:bg-gray-700">
                    <svg class="w-6 h-6 text-gray-500 dark:text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>

                <h2 class="text-sm font-semibold text-gray-800 dark:text-gray-100 mb-1">
                    Wall display is not enabled
                </h2>
                <p class="text-sm text-gray-500 dark:text-gray-400 mb-5">
                    Enable public access in Display configuration to activate the wall display.
                </p>

                <a
                    href="{{ route('settings.display') }}"
                    class="inline-block px-4 py-2 rounded-md text-sm font-semibold text-white
                           bg-primary-600 hover:bg-primary-700
                           focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2
                           dark:focus:ring-offset-gray-900 transition-colors"
                >
                    Go to Display configuration
                </a>
            </div>
        </div>

    @endif

@endsection
