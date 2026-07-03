<?php

namespace App\Http\Controllers\Web;

use App\Models\DisplaySetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function index(): View
    {
        return view('setting.index');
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
        ]);

        $settings = DisplaySetting::singleton();

        $settings->update([
            'columns'          => $validated['columns'],
            'interval_seconds' => $validated['interval_seconds'],
            'auto_slide'       => $request->boolean('auto_slide'),
            'is_public'        => $request->boolean('is_public'),
        ]);

        if ($request->boolean('regenerate_token')) {
            $settings->generatePublicToken();
        } elseif (!$request->boolean('is_public')) {
            $settings->revokePublicToken();
        }

        return redirect()->route('settings.display')->with('success', 'Settings updated');
    }
}
