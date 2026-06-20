<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Extrusion Monitor — Live Display</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            background: #0a0e1a;
            color: #e2e8f0;
            font-family: 'Roboto', sans-serif;
            height: 100vh;
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }
        .display-header {
            padding: 8px 16px;
            background: #111827;
            border-bottom: 1px solid #1e293b;
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 12px;
            color: #64748b;
        }
        .display-title { font-weight: 600; color: #94a3b8; letter-spacing: 0.1em; text-transform: uppercase; }
        .display-clock { font-variant-numeric: tabular-nums; }
        .grid-container {
            flex: 1;
            display: grid;
            grid-template-columns: repeat({{ $settings->columns }}, 1fr);
            gap: 12px;
            padding: 12px;
            overflow: hidden;
        }
        .machine-card {
            background: #111827;
            border: 1px solid #1e293b;
            border-radius: 8px;
            padding: 16px;
            display: flex;
            flex-direction: column;
            gap: 8px;
            transition: border-color 0.3s;
        }
        .machine-card.online  { border-color: #16a34a; }
        .machine-card.offline { border-color: #dc2626; }
        .machine-card.no-data { border-color: #334155; }
        .card-header { display: flex; justify-content: space-between; align-items: center; }
        .machine-name { font-size: 20px; font-weight: 700; color: #f1f5f9; }
        .badge {
            padding: 2px 10px; border-radius: 9999px;
            font-size: 11px; font-weight: 700; letter-spacing: 0.05em;
        }
        .badge-online  { background: #14532d; color: #4ade80; }
        .badge-offline { background: #7f1d1d; color: #fca5a5; }
        .badge-nodata  { background: #1e293b; color: #64748b; }
        .stat-row { display: flex; justify-content: space-between; font-size: 12px; color: #94a3b8; }
        .stat-value { font-weight: 600; color: #e2e8f0; font-variant-numeric: tabular-nums; }
        .operator-name { font-size: 11px; color: #64748b; margin-top: auto; }
        .loading-overlay {
            position: fixed; inset: 0; background: #0a0e1a;
            display: flex; align-items: center; justify-content: center;
            font-size: 14px; color: #64748b;
        }
    </style>
</head>
<body>
    <div class="display-header">
        <span class="display-title">Extrusion Monitor — Live Display</span>
        <span class="display-clock" id="clock">--:--:--</span>
    </div>

    <div class="grid-container" id="grid">
        <div class="loading-overlay" id="loader">Loading machine data...</div>
    </div>

    <script>
        // Clock
        function updateClock() {
            document.getElementById('clock').textContent =
                new Date().toLocaleTimeString('id-ID', { hour12: false });
        }
        setInterval(updateClock, 1000);
        updateClock();

        // Polling fallback — fetch machine status every 5 seconds
        const INTERVAL_MS = {{ $settings->interval_seconds * 1000 }};

        async function fetchStatus() {
            try {
                // Public display uses polling — no auth token needed for status
                // In production, this would connect to Reverb WebSocket
                document.getElementById('loader')?.remove();
            } catch (e) {
                console.error('Failed to fetch machine status', e);
            }
        }

        fetchStatus();
        setInterval(fetchStatus, 5000);

        // Auto-request fullscreen on load
        document.addEventListener('click', () => {
            if (!document.fullscreenElement) {
                document.documentElement.requestFullscreen?.();
            }
        }, { once: true });
    </script>
</body>
</html>
