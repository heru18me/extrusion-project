<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">

    <title>ExtruVision — Live Display</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        @keyframes marquee {
            0%   { transform: translateX(0); }
            100% { transform: translateX(-50%); }
        }
        .ticker-wrapper {
            display: flex;
            width: 100%;
            overflow: hidden;
            white-space: nowrap;
        }
        .ticker-content {
            flex-shrink: 0;
            min-width: 100%;
            animation: marquee {{ $settings->ticker_speed }}s linear infinite;
            padding-right: 4rem;
        }
        .ticker-wrapper:hover .ticker-content {
            animation-play-state: paused;
        }
    </style>

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('wallDisplay', () => ({
                token: @js($token),
                groupOrder: ['A', 'B', 'C', 'D'],
                groups: {},
                summary: { online: 0, offline: 0, no_data: 0, total: 0 },
                clock: '',
                loaded: false,
                autoSlide: @js($settings->auto_slide),
                intervalSeconds: @js($settings->interval_seconds),
                activeGroup: 'A',
                slideTimerId: null,
                isFullscreen: false,
                init() {
                    this.updateClock();
                    setInterval(() => this.updateClock(), 1000);
                    this.poll();
                    setInterval(() => this.poll(), 5000);
                    this.startSlideTimer();
                    document.addEventListener('fullscreenchange', () => {
                        this.isFullscreen = document.fullscreenElement !== null;
                    });
                },
                statusMeta(status) {
                    if (status.machine_status === true) {
                        return { label: 'ONLINE', accent: 'border-t-green-500', badge: 'bg-green-900/40 text-green-400' };
                    }
                    if (status.machine_status === false) {
                        return { label: 'OFFLINE', accent: 'border-t-red-500', badge: 'bg-red-900/40 text-red-400' };
                    }
                    return { label: 'NO DATA', accent: 'border-t-gray-600', badge: 'bg-gray-800 text-gray-400' };
                },
                updateClock() {
                    this.clock = new Date().toLocaleTimeString();
                },
                poll() {
                    fetch(`/api/v1/display/status?token=${encodeURIComponent(this.token)}`, {
                        headers: { 'Accept': 'application/json' }
                    })
                    .then(r => r.json())
                    .then(data => {
                        this.summary = data.data.summary;
                        this.groups  = data.data.groups;
                        this.loaded  = true;

                        if (this.autoSlide && (this.groups[this.activeGroup] || []).length === 0) {
                            const avail = this.nonEmptyGroups();
                            if (avail.length > 0) this.activeGroup = avail[0];
                        }
                    })
                    .catch(() => {});
                },
                nonEmptyGroups() {
                    return this.groupOrder.filter(g => (this.groups[g] || []).length > 0);
                },
                displayedMachines() {
                    if (this.autoSlide) {
                        return this.groups[this.activeGroup] || [];
                    }
                    return this.groupOrder.flatMap(g => this.groups[g] || []);
                },
                startSlideTimer() {
                    clearInterval(this.slideTimerId);
                    if (!this.autoSlide) return;
                    this.slideTimerId = setInterval(() => this.nextGroup(), this.intervalSeconds * 1000);
                },
                nextGroup() {
                    const avail = this.nonEmptyGroups();
                    if (avail.length === 0) return;
                    const idx = (avail.indexOf(this.activeGroup) + 1) % avail.length;
                    this.activeGroup = avail[idx];
                },
                jumpToGroup(g) {
                    this.activeGroup = g;
                    this.startSlideTimer();
                },
                toggleFullscreen() {
                    if (!document.fullscreenElement) {
                        document.documentElement.requestFullscreen();
                    } else {
                        document.exitFullscreen();
                    }
                },
                escapeHtml(value) {
                    return String(value ?? '').replace(/[&<>'"]/g, (c) => ({
                        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
                    }[c]));
                },
                tickerText() {
                    const s = this.summary;
                    const summaryPart =
                        `<span class="text-green-400 font-semibold">ONLINE</span>: ${s.online} | ` +
                        `<span class="text-red-400 font-semibold">OFFLINE</span>: ${s.offline} | ` +
                        `NO DATA: ${s.no_data} | TOTAL: ${s.total}`;

                    const all = this.groupOrder.flatMap(g => this.groups[g] || []);
                    const online = all.filter(m => m.machine_status === true);
                    const offline = all.filter(m => m.machine_status === false);

                    const parts = [summaryPart];

                    if (online.length > 0) {
                        parts.push(online.map(m =>
                            `<span class="text-green-400 font-semibold">RUNNING</span>: ${this.escapeHtml(m.machine_number)} ` +
                            `(${this.escapeHtml(m.operator_name || 'No operator')}, ${this.escapeHtml(m.last_updated_human || '—')})`
                        ).join('   '));
                    }

                    if (offline.length > 0) {
                        parts.push(offline.map(m =>
                            `<span class="text-red-400 font-semibold">OFFLINE</span>: ${this.escapeHtml(m.machine_number)} — ` +
                            `${this.escapeHtml(m.off_note || 'No reason given')}`
                        ).join('   '));
                    }

                    if (online.length === 0 && offline.length === 0) {
                        parts.push('All machines: no data recorded yet');
                    }

                    return parts.join('<span style="color:#90caf9"> ··· </span>');
                }
            }));
        });
    </script>
</head>
<body class="bg-gray-950 text-white font-sans antialiased h-screen overflow-hidden">

    <div x-data="wallDisplay" class="flex flex-col h-screen">

        {{-- ── Header ─────────────────────────────────────────────────────────── --}}
        <header class="flex-shrink-0 h-12 flex items-center justify-between px-4
                       bg-gray-900 border-b border-gray-800">

            <div class="flex items-center gap-3 min-w-0">
                <span class="font-bold text-sm tracking-wide text-gray-100">ExtruVision</span>
                <span class="text-xs text-gray-500 tabular-nums" x-text="clock"></span>
            </div>

            <div class="flex items-center gap-4 text-xs flex-shrink-0">
                <span class="flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-green-500"></span>
                    <span class="text-gray-400">Online</span>
                    <span class="font-semibold text-gray-100 tabular-nums" x-text="summary.online"></span>
                </span>
                <span class="flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-red-500"></span>
                    <span class="text-gray-400">Offline</span>
                    <span class="font-semibold text-gray-100 tabular-nums" x-text="summary.offline"></span>
                </span>
                <span class="flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-gray-500"></span>
                    <span class="text-gray-400">No data</span>
                    <span class="font-semibold text-gray-100 tabular-nums" x-text="summary.no_data"></span>
                </span>

                <button
                    type="button"
                    @click="toggleFullscreen()"
                    class="flex items-center gap-1.5 px-2 py-1 rounded bg-gray-800 hover:bg-gray-700
                           text-gray-200 font-medium"
                >
                    <svg x-show="!isFullscreen" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M4 9V5a1 1 0 0 1 1-1h4M20 9V5a1 1 0 0 0-1-1h-4M4 15v4a1 1 0 0 0 1 1h4M20 15v4a1 1 0 0 1-1 1h-4" />
                    </svg>
                    <svg x-show="isFullscreen" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M9 4v4a1 1 0 0 1-1 1H4M15 4v4a1 1 0 0 0 1 1h4M9 20v-4a1 1 0 0 0-1-1H4M15 20v-4a1 1 0 0 1 1-1h4" />
                    </svg>
                    <span x-text="isFullscreen ? 'Exit fullscreen' : 'Fullscreen'"></span>
                </button>
            </div>
        </header>

        {{-- ── Machine grid ───────────────────────────────────────────────────── --}}
        <main class="flex-1 min-h-0 overflow-y-auto p-3">

            <p x-show="!loaded" class="text-sm text-gray-500 text-center mt-8">
                Loading machine data...
            </p>

            <template x-if="loaded && autoSlide">
                <div class="flex items-center justify-center gap-2 mb-3">
                    <template x-for="g in groupOrder" :key="g">
                        <button
                            type="button"
                            @click="jumpToGroup(g)"
                            class="px-3 py-1 rounded-full text-xs font-semibold"
                            :class="activeGroup === g
                                ? 'bg-primary-600 text-white'
                                : 'bg-gray-800 text-gray-400 hover:bg-gray-700'"
                        >
                            <span x-text="g"></span>
                        </button>
                    </template>
                </div>
            </template>

            <p x-show="loaded && autoSlide" class="text-center text-4xl font-bold text-gray-100 mb-4">
                Group <span x-text="activeGroup"></span>
            </p>

            <div
                x-show="loaded"
                class="grid gap-3"
                style="grid-template-columns: repeat({{ $settings->columns }}, minmax(0, 1fr));"
            >
                <template x-for="status in displayedMachines()" :key="status.machine_id">
                    <div
                        class="relative flex flex-col gap-2 rounded-lg border border-gray-800 border-t-4
                               bg-gray-900 p-4"
                        :class="statusMeta(status).accent"
                    >
                        <div class="flex items-start justify-between gap-2">
                            <p class="text-3xl font-bold leading-none text-gray-50" x-text="status.machine_number"></p>

                            <span
                                x-show="status.input_mode === 'iot'"
                                class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold
                                       bg-primary-900/40 text-primary-300"
                            >
                                IoT
                            </span>
                        </div>

                        <span
                            class="inline-flex w-fit items-center px-2 py-0.5 rounded-full text-xs font-semibold"
                            :class="statusMeta(status).badge"
                            x-text="statusMeta(status).label"
                        ></span>

                        <div class="text-xs text-gray-400 space-y-0.5 mt-1">
                            <p>
                                <span class="font-medium text-gray-300">Operator</span>:
                                <span x-text="status.operator_name || '—'"></span>
                            </p>
                            <p>
                                <span class="font-medium text-gray-300">Last updated</span>:
                                <span x-text="status.last_updated_human || '—'"></span>
                            </p>
                        </div>

                        <p
                            x-show="status.machine_status === false && status.off_note"
                            class="text-xs text-red-400 border-t border-gray-800 pt-2 mt-1"
                        >
                            <span class="font-semibold">Downtime note</span>: <span x-text="status.off_note"></span>
                        </p>
                    </div>
                </template>
            </div>
        </main>

        {{-- ── Ticker banner ──────────────────────────────────────────────────── --}}
        {{-- Marquee: two identical spans, each min-width:100%, animated together.
             When the first scrolls fully out, the second (already in place) takes
             over seamlessly — padding-right on each span gives a visible gap. --}}
        <footer
            class="ticker-bar flex-shrink-0 h-12 flex items-center"
            style="background: linear-gradient(90deg, #0d47a1 0%, #1565c0 50%, #0d47a1 100%); box-shadow: 0 -2px 12px rgba(21, 101, 192, 0.4);"
        >
            <div class="ticker-wrapper">
                <span class="ticker-content px-4 text-sm text-gray-300 font-medium" x-html="tickerText()"></span>
                <span class="ticker-content px-4 text-sm text-gray-300 font-medium" x-html="tickerText()"></span>
            </div>
        </footer>

    </div>

</body>
</html>
