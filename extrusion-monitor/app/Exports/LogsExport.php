<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class LogsExport implements FromCollection, WithHeadings, WithMapping
{
    /**
     * @param \Illuminate\Support\Collection $logs
     */
    public function __construct(protected $logs)
    {
    }

    /**
     * @return \Illuminate\Support\Collection
     */
    public function collection()
    {
        return $this->logs;
    }

    /**
     * @return array
     */
    public function headings(): array
    {
        return [
            'Log ID',
            'Machine Number',
            'Operator Name',
            'Product Name',
            'Shift',
            'Status',
            'Off Note',
            'RPM',
            'RPM %',
            'Line Speed',
            'Speed %',
            'Blower Hz',
            'Blower %',
            'Output (Kg/Hr)',
            'Yield',
            'BUR',
            'Logged At',
        ];
    }

    /**
     * @param \App\Models\MachineLog $log
     * @return array
     */
    public function map($log): array
    {
        $rpmPct = null;
        if ($log->rpm !== null && $log->snapshot_max_rpm > 0) {
            $rpmPct = round(($log->rpm / $log->snapshot_max_rpm) * 100, 2);
        }

        $speedPct = null;
        if ($log->line_speed !== null && $log->snapshot_max_speed > 0) {
            $speedPct = round(($log->line_speed / $log->snapshot_max_speed) * 100, 2);
        }

        $blowerPct = null;
        if ($log->blower_hz !== null && $log->snapshot_max_blower > 0) {
            $blowerPct = round(($log->blower_hz / $log->snapshot_max_blower) * 100, 2);
        }

        return [
            $log->id,
            $log->machine?->machine_number,
            $log->operator?->name,
            $log->product?->item_name,
            $log->shift == 1 ? 'Pagi (1)' : 'Malam (2)',
            $log->machine_status ? 'ON' : 'OFF',
            $log->off_note,
            $log->rpm !== null ? round($log->rpm, 2) : null,
            $rpmPct,
            $log->line_speed !== null ? round($log->line_speed, 2) : null,
            $speedPct,
            $log->blower_hz !== null ? round($log->blower_hz, 2) : null,
            $blowerPct,
            $log->output_kg_hr !== null ? round($log->output_kg_hr, 2) : null,
            $log->yield_value !== null ? round($log->yield_value, 3) : null,
            $log->bur_value !== null ? round($log->bur_value, 3) : null,
            $log->logged_at?->toIso8601String(),
        ];
    }
}
