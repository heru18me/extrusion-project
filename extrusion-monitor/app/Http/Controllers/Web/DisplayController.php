<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\DisplaySetting;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * DisplayController — Public fullscreen wall display.
 *
 * Route: GET /display/{token}  [public, no auth]
 * Validates token against display_settings.public_token + is_public = true.
 * Renders a full-page Blade view (no sidebar, no header).
 */
class DisplayController extends Controller
{
    public function show(string $token): Response|\Illuminate\Http\RedirectResponse
    {
        $settings = DisplaySetting::singleton();

        // Validate: public access must be enabled AND token must match
        if (!$settings->is_public || $settings->public_token !== $token) {
            // Redirect to web login — not the API (no JSON response)
            return redirect()->route('login');
        }

        return response()->view('display.show', [
            'settings' => $settings,
        ]);
    }
}
