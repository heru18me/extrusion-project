<?php

namespace App\Http\Controllers\Web;

use App\Models\DeviceToken;
use App\Models\DisplaySetting;
use App\Models\HeaterConfig;
use App\Models\Machine;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function index(): View
    {
        $machines = Machine::orderBy('machine_number')->paginate(20);

        return view('setting.index', compact('machines'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'machine_number' => 'required|string|max:20|unique:machines,machine_number',
            'max_rpm'        => 'required|numeric|min:0',
            'max_line_speed' => 'required|numeric|min:0',
            'max_blower_hz'  => 'required|numeric|min:0',
            'die_head_size'  => 'required|numeric|min:0',
            'input_mode'     => 'required|in:manual,iot',
            'target_output_per_shift' => 'nullable|numeric|min:0',
            'target_yield'            => 'nullable|numeric|min:0',
        ]);

        Machine::create($validated);

        return redirect()->back()->with('success', 'Machine added successfully.');
    }

    public function update(Request $request, Machine $machine): RedirectResponse
    {
        $validated = $request->validate([
            'machine_number' => ['required', 'string', 'max:20', Rule::unique('machines', 'machine_number')->ignore($machine->id)],
            'max_rpm'        => 'required|numeric|min:0',
            'max_line_speed' => 'required|numeric|min:0',
            'max_blower_hz'  => 'required|numeric|min:0',
            'die_head_size'  => 'required|numeric|min:0',
            'input_mode'     => 'required|in:manual,iot',
            'target_output_per_shift' => 'nullable|numeric|min:0',
            'target_yield'            => 'nullable|numeric|min:0',
        ]);

        $machine->update($validated);

        return redirect()->back()->with('success', 'Machine updated successfully.');
    }

    public function toggle(Machine $machine): RedirectResponse
    {
        $machine->is_active = !$machine->is_active;
        $machine->save();

        $message = $machine->is_active ? 'Machine activated.' : 'Machine deactivated.';

        return redirect()->back()->with('success', $message);
    }

    public function heater(Machine $machine): View
    {
        $machine->load(['heaterConfigs' => function ($query) {
            $query->orderBy('screw_name')->orderBy('order_position');
        }]);

        $heaterGroups = $machine->heaterConfigs->groupBy('screw_name');

        return view('setting.heater', compact('machine', 'heaterGroups'));
    }

    public function storeHeater(Request $request, Machine $machine): RedirectResponse
    {
        $validated = $request->validate([
            'screw_name'     => 'nullable|string|max:50',
            'zone_name'      => 'required|string|max:20',
            'order_position' => 'required|integer|min:1',
        ]);

        $machine->heaterConfigs()->create($validated);

        return redirect()->back()->with('success', 'Heater zone added.');
    }

    public function toggleHeater(HeaterConfig $heaterConfig): RedirectResponse
    {
        $heaterConfig->is_active = !$heaterConfig->is_active;
        $heaterConfig->save();

        $message = $heaterConfig->is_active ? 'Zone activated.' : 'Zone deactivated.';

        return redirect()->back()->with('success', $message);
    }

    public function iot(Machine $machine): View
    {
        $machine->load(['deviceTokens' => function ($query) {
            $query->orderBy('created_at', 'desc');
        }]);

        return view('setting.iot', compact('machine'));
    }

    public function storeToken(Request $request, Machine $machine): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
        ]);

        $plainToken = Str::random(40);

        $machine->deviceTokens()->create([
            'name'      => $validated['name'],
            'token'     => DeviceToken::hashToken($plainToken),
            'is_active' => true,
        ]);

        return redirect()->back()
            ->with('success', 'Token generated.')
            ->with('plain_token', $plainToken);
    }

    public function revokeToken(DeviceToken $deviceToken): RedirectResponse
    {
        $deviceToken->is_active = false;
        $deviceToken->save();

        return redirect()->back()->with('success', 'Token revoked.');
    }

    public function display(): View
    {
        $settings = DisplaySetting::singleton();

        return view('setting.display', compact('settings'));
    }

    public function updateDisplay(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'columns'          => 'required|in:2,3,4',
            'interval_seconds' => 'required|integer|min:5|max:60',
            'auto_slide'       => 'boolean',
            'is_public'        => 'boolean',
            'regenerate_token' => 'boolean',
            'ticker_speed'     => 'required|integer|min:30|max:600',
        ]);

        $settings = DisplaySetting::singleton();

        $settings->update([
            'columns'          => $validated['columns'],
            'interval_seconds' => $validated['interval_seconds'],
            'auto_slide'       => $request->boolean('auto_slide'),
            'is_public'        => $request->boolean('is_public'),
            'ticker_speed'     => $validated['ticker_speed'],
        ]);

        if ($request->boolean('regenerate_token')) {
            $settings->generatePublicToken();
        } elseif (!$request->boolean('is_public')) {
            $settings->revokePublicToken();
        }

        return redirect()->route('settings.display')->with('success', 'Settings updated');
    }
}
