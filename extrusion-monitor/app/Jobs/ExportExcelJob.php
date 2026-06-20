<?php

namespace App\Jobs;

use App\Exports\LogsExport;
use App\Models\MachineLog;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Maatwebsite\Excel\Facades\Excel;

class ExportExcelJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     */
    public function __construct(
        protected ?int $machineId,
        protected string $dateFrom,
        protected string $dateTo,
        protected string $filename
    ) {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $query = MachineLog::with(['machine', 'operator', 'product'])
            ->whereDate('logged_at', '>=', $this->dateFrom)
            ->whereDate('logged_at', '<=', $this->dateTo);

        if ($this->machineId) {
            $query->where('machine_id', $this->machineId);
        }

        $logs = $query->orderBy('logged_at')->get();

        Excel::store(
            new LogsExport($logs),
            $this->filename,
            'exports'
        );
    }
}
