<?php

namespace App\Jobs;

use App\Models\Machine;
use App\Models\MachineLog;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;

class ExportPdfJob implements ShouldQueue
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
        $machine = $this->machineId ? Machine::find($this->machineId) : null;

        $pdf = Pdf::loadView('exports.pdf', [
            'logs' => $logs,
            'machine' => $machine,
            'dateFrom' => $this->dateFrom,
            'dateTo' => $this->dateTo,
        ]);

        Storage::disk('exports')->put($this->filename, $pdf->output());
    }
}
