<?php

namespace App\Http\Controllers\Web;

use App\Exports\LogsExport;
use App\Models\Customer;
use App\Models\Machine;
use App\Models\MachineLog;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

class HistoryController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $this->filtersFromRequest($request, withDefaults: true);

        $logs = MachineLog::filtered($filters)
            ->orderByDesc('logged_at')
            ->paginate(10)
            ->withQueryString();

        $machines  = Machine::where('is_active', true)->orderBy('id')->get();
        $customers = Customer::where('is_active', true)->orderBy('name')->get();

        return view('history.index', compact('logs', 'machines', 'customers', 'filters'));
    }

    public function exportPdf(Request $request): Response|RedirectResponse
    {
        $filters = $this->filtersFromRequest($request, withDefaults: false);

        if ($error = $this->validateExportFilters($filters)) {
            return redirect()->back()->withErrors(['export' => $error]);
        }

        $logs = MachineLog::filtered($filters)->orderBy('logged_at')->get();
        $machine = $filters['machine_id'] ? Machine::find($filters['machine_id']) : null;

        $pdf = Pdf::loadView('exports.pdf', [
            'logs'     => $logs,
            'machine'  => $machine,
            'dateFrom' => $filters['date_from'],
            'dateTo'   => $filters['date_to'],
        ]);

        return $pdf->download('history_export.pdf');
    }

    public function exportExcel(Request $request): BinaryFileResponse|RedirectResponse
    {
        $filters = $this->filtersFromRequest($request, withDefaults: false);

        if ($error = $this->validateExportFilters($filters)) {
            return redirect()->back()->withErrors(['export' => $error]);
        }

        $logs = MachineLog::filtered($filters)->orderBy('logged_at')->get();

        return Excel::download(new LogsExport($logs), 'history_export.xlsx');
    }

    /**
     * Build the shared filter set used by index() and the export actions.
     * Export requires an explicit date range, so defaults are skipped there.
     */
    private function filtersFromRequest(Request $request, bool $withDefaults): array
    {
        return [
            'date_from'   => $request->query('date_from', $withDefaults ? now()->subDays(6)->toDateString() : null),
            'date_to'     => $request->query('date_to', $withDefaults ? now()->toDateString() : null),
            'machine_id'  => $request->query('machine_id'),
            'customer_id' => $request->query('customer_id'),
            'shift'       => $request->query('shift'),
        ];
    }

    private function validateExportFilters(array $filters): ?string
    {
        if (empty($filters['date_from']) || empty($filters['date_to'])) {
            return 'Please select a date range to export.';
        }

        $dateFrom = Carbon::parse($filters['date_from']);
        $dateTo   = Carbon::parse($filters['date_to']);

        if ($dateFrom->diffInDays($dateTo) > 30) {
            return 'Maximum export range is 31 days';
        }

        return null;
    }
}
