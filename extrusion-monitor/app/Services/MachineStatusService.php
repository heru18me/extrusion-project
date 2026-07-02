<?php

namespace App\Services;

use App\Models\Machine;
use App\Models\MachineLog;
use Illuminate\Support\Collection;

class MachineStatusService
{
    /**
     * Status ON/OFF/NO DATA terbaru untuk semua mesin aktif.
     * Diurutkan by id — sesuai urutan seed (natural: A3, A4, A5(a)... bukan alfabetis string).
     * Latest log per mesin diambil lewat satu query (joinSub), bukan N+1.
     */
    public function getStatuses(): Collection
    {
        $latestLogs = MachineLog::query()
            ->select('machine_logs.*')
            ->joinSub(
                MachineLog::query()
                    ->selectRaw('machine_id, MAX(logged_at) as latest_logged_at')
                    ->groupBy('machine_id'),
                'latest_logs',
                function ($join) {
                    $join->on('machine_logs.machine_id', '=', 'latest_logs.machine_id')
                        ->on('machine_logs.logged_at', '=', 'latest_logs.latest_logged_at');
                }
            )
            ->with('operator')
            ->get()
            ->unique('machine_id')
            ->keyBy('machine_id');

        return Machine::where('is_active', true)
            ->orderBy('id')
            ->get()
            ->map(function (Machine $machine) use ($latestLogs) {
                $latestLog = $latestLogs->get($machine->id);

                return [
                    'machine_id'         => $machine->id,
                    'machine_number'     => $machine->machine_number,
                    'machine_status'     => $latestLog?->machine_status,
                    'input_mode'         => $machine->input_mode,
                    'last_logged_at'     => $latestLog?->logged_at,
                    'last_updated_human' => $latestLog?->logged_at?->diffForHumans(),
                    'operator_name'      => $latestLog?->operator?->name,
                    'off_note'           => $latestLog?->off_note,
                ];
            });
    }

    /**
     * Status dikelompokkan berdasarkan huruf awal machine_number (A/B/C/D).
     */
    public function getGroupedStatuses(): Collection
    {
        return $this->getStatuses()->groupBy(fn (array $status) => substr($status['machine_number'], 0, 1));
    }
}
