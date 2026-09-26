<?php

namespace App\Services;

use App\Models\Machine;
use App\Models\MachineLog;

class ShiftEstimationService
{
    /**
     * Determine the current shift window (Morning 08:00–20:00, Night 20:00–08:00).
     */
    public function getCurrentShift(): array
    {
        $now = now()->setTimezone('Asia/Kuala_Lumpur');
        $hour = (int) $now->format('H');

        if ($hour >= 8 && $hour < 20) {
            $shiftNumber = 1;
            $shiftStart = $now->copy()->setTime(8, 0, 0);
            $shiftEnd   = $now->copy()->setTime(20, 0, 0);
        } else {
            $shiftNumber = 2;
            if ($hour >= 20) {
                $shiftStart = $now->copy()->setTime(20, 0, 0);
                $shiftEnd   = $now->copy()->addDay()->setTime(8, 0, 0);
            } else {
                $shiftStart = $now->copy()->subDay()->setTime(20, 0, 0);
                $shiftEnd   = $now->copy()->setTime(8, 0, 0);
            }
        }

        return [
            'number'         => $shiftNumber,
            'label'          => $shiftNumber === 1 ? 'Morning shift' : 'Night shift',
            'start'          => $shiftStart,
            'end'            => $shiftEnd,
            'shift_end_hour' => 20,
        ];
    }

    /**
     * Time-weighted output estimation for a machine over the current shift,
     * using the duration each log was in effect (until the next log, or shift
     * end for the last log — never now(), so the estimate stays static between
     * new log entries).
     */
    public function estimateShiftOutput(Machine $machine, array $shift): array
    {
        $logs = MachineLog::where('machine_id', $machine->id)
            ->where('logged_at', '>=', $shift['start'])
            ->where('logged_at', '<=', $shift['end'])
            ->orderBy('logged_at', 'asc')
            ->get();

        if ($logs->isEmpty()) {
            return [
                'estimated_output' => 0,
                'running_hours'    => 0,
                'downtime_hours'   => 0,
                'is_online'        => false,
                'machine_number'   => $machine->machine_number,
                'machine_id'       => $machine->id,
                'target'           => $machine->target_output_per_shift ?? 0,
            ];
        }

        $totalOutput     = 0;
        $runningMinutes  = 0;
        $downtimeMinutes = 0;
        $shiftEnd        = $shift['end']; // always project to shift end

        foreach ($logs as $index => $log) {
            $logStart = $log->logged_at;
            $nextLog  = $logs->get($index + 1);

            // If there is a next log: duration = until next log
            // If this is the LAST log: duration = until SHIFT END (not now())
            $logEnd = $nextLog ? $nextLog->logged_at : $shiftEnd;

            // Clamp within shift boundaries
            if ($logEnd->gt($shiftEnd)) {
                $logEnd = $shiftEnd;
            }
            if ($logStart->lt($shift['start'])) {
                $logStart = $shift['start'];
            }

            $durationHours = max(0, $logStart->diffInMinutes($logEnd) / 60);

            if ($log->machine_status && $log->output_kg_hr) {
                $totalOutput    += $log->output_kg_hr * $durationHours;
                $runningMinutes += $durationHours * 60;
            } else {
                $downtimeMinutes += $durationHours * 60;
            }
        }

        $lastLog = $logs->last();

        return [
            'estimated_output' => round($totalOutput, 2),
            'running_hours'    => round($runningMinutes / 60, 2),
            'downtime_hours'   => round($downtimeMinutes / 60, 2),
            'is_online'        => $lastLog?->machine_status ?? false,
            'machine_number'   => $machine->machine_number,
            'machine_id'       => $machine->id,
            'target'           => $machine->target_output_per_shift ?? 0,
        ];
    }
}
