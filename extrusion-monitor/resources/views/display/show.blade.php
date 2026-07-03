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
</head>
<body class="bg-gray-950 text-white font-sans antialiased h-screen overflow-hidden">

    <div
        x-data="{
            token: @js($token),
            groups: {},
            summary: { online: 0, offline: 0, no_data: 0, total: 0 },
            clock: '',
            loaded: false,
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
                })
                .catch(() => {});
            }
        }"
        x-init="
            updateClock();
            setInterval(() => updateClock(), 1000);
            poll();
            setInterval(() => poll(), 5000);
        "
        class="flex flex-col h-screen"
    >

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
            </div>
        </header>

        {{-- ── Machine grid ───────────────────────────────────────────────────── --}}
        <main class="flex-1 min-h-0 overflow-y-auto p-3">

            <p x-show="!loaded" class="text-sm text-gray-500 text-center mt-8">
                Loading machine data...
            </p>

            <div
                x-show="loaded"
                class="grid gap-3"
                style="grid-template-columns: repeat({{ $settings->columns }}, minmax(0, 1fr));"
            >
                @foreach (['A', 'B', 'C', 'D'] as $letter)
                    <template x-for="status in (groups['{{ $letter }}'] || [])" :key="status.machine_id">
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
                @endforeach
            </div>
        </main>

    </div>

</body>
</html>
