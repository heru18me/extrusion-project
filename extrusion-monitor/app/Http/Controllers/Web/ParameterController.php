<?php

namespace App\Http\Controllers\Web;

use App\Services\MachineStatusService;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

class ParameterController extends Controller
{
    public function __construct(private readonly MachineStatusService $statusService)
    {
    }

    public function index(): View
    {
        $statuses = $this->statusService->getStatuses();

        return view('parameter.index', compact('statuses'));
    }
}
