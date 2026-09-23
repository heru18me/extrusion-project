<?php

namespace App\Http\Controllers\Web;

use App\Events\MachineLogUpdated;
use App\Models\Customer;
use App\Models\HeaterValue;
use App\Models\Machine;
use App\Models\MachineLog;
use App\Models\Product;
use App\Models\User;
use App\Services\CalculationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

class ParameterController extends Controller
{
    public function __construct(private readonly CalculationService $calc)
    {
    }

    /**
     * GET /parameter
     * Mobile-friendly parameter input form for admins.
     */
    public function index(): View
    {
        $machines = Machine::where('is_active', true)
            ->orderBy('machine_number')
            ->get(['id', 'machine_number', 'max_rpm', 'max_line_speed', 'max_blower_hz', 'die_head_size']);

        $users = User::whereIn('role', ['operator', 'admin'])
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'operator_number']);

        $customers = Customer::where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('parameter.index', compact('machines', 'users', 'customers'));
    }

    /**
     * GET /parameter/machine/{machine}/data
     * Heater zone layout for the selected machine, grouped by screw.
     */
    public function machineData(Machine $machine): JsonResponse
    {
        $heaterConfigs = $machine->heaterConfigs()
            ->where('is_active', true)
            ->orderBy('order_position')
            ->get(['id', 'screw_name', 'zone_name']);

        $isMultiScrew = $heaterConfigs->contains(fn ($config) => $config->screw_name !== null);

        $screwOrder = ['A-OUT', 'B-MID', 'C-INNER'];

        $heaterGroups = $isMultiScrew
            ? $heaterConfigs
                ->groupBy('screw_name')
                ->sortBy(fn ($zones, $screwName) => array_search($screwName, $screwOrder, true))
                ->map(fn ($zones, $screwName) => [
                    'screw_name' => $screwName,
                    'zones' => $zones->map(fn ($zone) => [
                        'id' => $zone->id,
                        'zone_name' => $zone->zone_name,
                    ])->values(),
                ])
                ->values()
            : collect([
                [
                    'screw_name' => null,
                    'zones' => $heaterConfigs->map(fn ($zone) => [
                        'id' => $zone->id,
                        'zone_name' => $zone->zone_name,
                    ])->values(),
                ],
            ]);

        return response()->json([
            'machine_id' => $machine->id,
            'machine_number' => $machine->machine_number,
            'max_rpm' => $machine->max_rpm,
            'max_line_speed' => $machine->max_line_speed,
            'max_blower_hz' => $machine->max_blower_hz,
            'die_head_size' => $machine->die_head_size,
            'target_output_per_shift' => $machine->target_output_per_shift,
            'target_yield' => $machine->target_yield,
            'heater_type' => $isMultiScrew ? 'multi' : 'single',
            'heater_groups' => $heaterGroups,
        ]);
    }

    /**
     * GET /parameter/products/{customer}
     */
    public function productsByCustomer(Customer $customer): JsonResponse
    {
        $products = Product::where('customer_id', $customer->id)
            ->where('is_active', true)
            ->orderBy('item_name')
            ->get(['id', 'item_name as name', 'revision', 'layer', 'density', 'thickness', 'width', 'plastic_type', 'target_bur_min']);

        return response()->json($products);
    }

    /**
     * POST /parameter/store
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'machine_id' => 'required|exists:machines,id',
            'operator_id' => 'required|exists:users,id',
            'shift' => 'required|in:1,2',
            'machine_status' => 'required|boolean',
            'off_note' => 'required_if:machine_status,false|nullable|string|max:500',
            'customer_id' => 'nullable|exists:customers,id',
            'product_id' => 'nullable|exists:products,id',
            'rpm' => 'nullable|numeric|min:0',
            'line_speed' => 'nullable|numeric|min:0',
            'blower_hz' => 'nullable|numeric|min:0',
            'stabilizer_size' => 'nullable|numeric|min:0',
            'output_kg_hr' => 'nullable|numeric|min:0',
            'yield_value' => 'nullable|numeric|min:0',
            'bur_value' => 'nullable|numeric|min:0',
            'heater_values' => 'nullable|array',
            'heater_values.*.heater_config_id' => 'required|exists:heater_configs,id',
            'heater_values.*.temperature' => 'required|numeric|min:0|max:999',
        ]);

        $machine = Machine::findOrFail($validated['machine_id']);
        $machineStatus = $request->boolean('machine_status');

        if ($machineStatus) {
            $activeHeaterConfigIds = $machine->heaterConfigs()->where('is_active', true)->pluck('id');

            if ($activeHeaterConfigIds->isNotEmpty()) {
                $filledHeaterConfigIds = collect($validated['heater_values'] ?? [])
                    ->filter(fn ($hv) => $hv['temperature'] !== null && $hv['temperature'] !== '')
                    ->pluck('heater_config_id')
                    ->map(fn ($id) => (int) $id);

                if ($activeHeaterConfigIds->diff($filledHeaterConfigIds)->isNotEmpty()) {
                    return back()
                        ->withErrors(['heater_values' => 'Semua zona heater wajib diisi saat mesin ON.'])
                        ->withInput();
                }
            }
        }

        $outputKgHr = null;
        $yieldValue = null;
        $burValue = null;

        if ($machineStatus) {
            $product = ! empty($validated['product_id']) ? Product::find($validated['product_id']) : null;

            if ($product) {
                $lineSpeed = (float) ($validated['line_speed'] ?? 0);
                $rpm = (float) ($validated['rpm'] ?? 0);

                $outputKgHr = $this->calc->calculateOutput(
                    $product->layer,
                    $product->density,
                    $product->thickness,
                    $product->width,
                    $lineSpeed,
                );

                $yieldValue = $this->calc->calculateYield($outputKgHr, $rpm);

                $burValue = $this->calc->calculateBUR(
                    $product->width,
                    $validated['stabilizer_size'] ?? null,
                    $machine->die_head_size,
                );
            }
        }

        $log = MachineLog::create([
            'machine_id' => $machine->id,
            'operator_id' => $validated['operator_id'],
            'customer_id' => $machineStatus ? ($validated['customer_id'] ?? null) : null,
            'product_id' => $machineStatus ? ($validated['product_id'] ?? null) : null,
            'shift' => $validated['shift'],
            'machine_status' => $machineStatus,
            'off_note' => $machineStatus ? null : $validated['off_note'],
            'rpm' => $machineStatus ? ($validated['rpm'] ?? null) : null,
            'line_speed' => $machineStatus ? ($validated['line_speed'] ?? null) : null,
            'blower_hz' => $machineStatus ? ($validated['blower_hz'] ?? null) : null,
            'stabilizer_size' => $validated['stabilizer_size'] ?? null,
            'output_kg_hr' => $machineStatus ? $outputKgHr : null,
            'yield_value' => $machineStatus ? $yieldValue : null,
            'bur_value' => $machineStatus ? $burValue : null,
            'snapshot_max_rpm' => $machine->max_rpm,
            'snapshot_max_speed' => $machine->max_line_speed,
            'snapshot_max_blower' => $machine->max_blower_hz,
            'snapshot_die_head' => $machine->die_head_size,
            'logged_at' => now(),
        ]);

        if ($machineStatus && ! empty($validated['heater_values'])) {
            foreach ($validated['heater_values'] as $hv) {
                HeaterValue::create([
                    'log_id' => $log->id,
                    'heater_config_id' => $hv['heater_config_id'],
                    'temperature_celsius' => $hv['temperature'],
                ]);
            }
        }

        event(new MachineLogUpdated($log));

        return redirect()->route('parameter')->with('success', 'Parameter berhasil disimpan');
    }
}
