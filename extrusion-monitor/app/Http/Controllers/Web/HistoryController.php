<?php

namespace App\Http\Controllers\Web;

use App\Models\Customer;
use App\Models\Machine;
use App\Models\MachineLog;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

class HistoryController extends Controller
{
    public function index(Request $request): View
    {
        $filters = [
            'date_from'   => $request->query('date_from', now()->subDays(6)->toDateString()),
            'date_to'     => $request->query('date_to', now()->toDateString()),
            'machine_id'  => $request->query('machine_id'),
            'customer_id' => $request->query('customer_id'),
            'shift'       => $request->query('shift'),
        ];

        $logs = MachineLog::filtered($filters)
            ->orderByDesc('logged_at')
            ->paginate(50)
            ->withQueryString();

        $machines  = Machine::where('is_active', true)->orderBy('id')->get();
        $customers = Customer::where('is_active', true)->orderBy('name')->get();

        return view('history.index', compact('logs', 'machines', 'customers', 'filters'));
    }
}
