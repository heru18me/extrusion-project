<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Production Log Report</title>
    <style>
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 10px;
            color: #333333;
            margin: 0;
            padding: 0;
        }
        .header {
            margin-bottom: 15px;
            border-bottom: 2px solid #1565C0;
            padding-bottom: 8px;
        }
        .header h1 {
            font-size: 18px;
            color: #1565C0;
            margin: 0 0 3px 0;
        }
        .header p {
            margin: 0;
            font-size: 10px;
            color: #666666;
        }
        .meta-info {
            margin-bottom: 15px;
            background-color: #f8f9fa;
            border: 1px solid #e9ecef;
            padding: 8px;
            border-radius: 4px;
        }
        .meta-table {
            width: 100%;
            border-collapse: collapse;
        }
        .meta-table td {
            padding: 2px 0;
        }
        .meta-label {
            font-weight: bold;
            color: #495057;
            width: 15%;
        }
        .meta-value {
            color: #212529;
            width: 35%;
        }
        .logs-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 5px;
        }
        .logs-table th {
            background-color: #1565C0;
            color: #ffffff;
            font-weight: bold;
            text-align: left;
            padding: 5px;
            border: 1px solid #1565C0;
            font-size: 9px;
        }
        .logs-table td {
            padding: 5px;
            border: 1px solid #dee2e6;
            vertical-align: top;
            font-size: 8.5px;
        }
        .logs-table tr:nth-child(even) {
            background-color: #f8f9fa;
        }
        .status-on {
            color: #2e7d32;
            font-weight: bold;
        }
        .status-off {
            color: #c62828;
            font-weight: bold;
        }
        .footer {
            position: fixed;
            bottom: -15px;
            left: 0;
            right: 0;
            height: 15px;
            text-align: center;
            font-size: 8px;
            color: #999999;
            border-top: 1px solid #dee2e6;
            padding-top: 3px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Extrusion Production Report</h1>
        <p>Generated on {{ now()->toDateTimeString() }}</p>
    </div>

    <div class="meta-info">
        <table class="meta-table">
            <tr>
                <td class="meta-label">Machine:</td>
                <td class="meta-value">{{ $machine ? $machine->machine_number : 'All Machines' }}</td>
                <td class="meta-label">Date Range:</td>
                <td class="meta-value">{{ $dateFrom }} to {{ $dateTo }}</td>
            </tr>
        </table>
    </div>

    <table class="logs-table">
        <thead>
            <tr>
                <th>Date/Time</th>
                <th>Operator</th>
                <th>Product</th>
                <th>Shift</th>
                <th>Status</th>
                <th>RPM</th>
                <th>Speed</th>
                <th>Output</th>
                <th>Yield</th>
                <th>BUR</th>
                <th>Notes</th>
            </tr>
        </thead>
        <tbody>
            @forelse($logs as $log)
                <tr>
                    <td>{{ $log->logged_at ? $log->logged_at->format('Y-m-d H:i') : '-' }}</td>
                    <td>{{ $log->operator?->name }}</td>
                    <td>{{ $log->product?->item_name ?? '-' }}</td>
                    <td>{{ $log->shift == 1 ? 'Pagi (1)' : 'Malam (2)' }}</td>
                    <td>
                        @if($log->machine_status)
                            <span class="status-on">ON</span>
                        @else
                            <span class="status-off">OFF</span>
                        @endif
                    </td>
                    <td>{{ $log->rpm !== null ? round($log->rpm, 2) : '-' }}</td>
                    <td>{{ $log->line_speed !== null ? round($log->line_speed, 2) : '-' }}</td>
                    <td>{{ $log->output_kg_hr !== null ? round($log->output_kg_hr, 2) : '-' }}</td>
                    <td>{{ $log->yield_value !== null ? round($log->yield_value, 3) : '-' }}</td>
                    <td>{{ $log->bur_value !== null ? round($log->bur_value, 3) : '-' }}</td>
                    <td>{{ $log->off_note ?? '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="11" style="text-align: center;">No logs found for this period.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        Extrusion Monitor System — Confidential
    </div>
</body>
</html>
