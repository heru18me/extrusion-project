<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Display\UpdateDisplaySettingsRequest;
use App\Models\DisplaySetting;
use Illuminate\Http\JsonResponse;

class DisplaySettingsController extends Controller
{
    /**
     * GET /api/v1/display/settings
     * [admin]
     *
     * Ambil konfigurasi display wall monitor.
     * Selalu kembalikan baris singleton (id = 1).
     */
    public function show(): JsonResponse
    {
        $settings = DisplaySetting::singleton();

        return response()->json([
            'data' => $this->formatSettings($settings),
        ]);
    }

    /**
     * PUT /api/v1/display/settings
     * [admin]
     *
     * Update konfigurasi display.
     * Jika regenerate_token = true, buat token publik baru.
     * Jika is_public = false, revoke token publik.
     */
    public function update(UpdateDisplaySettingsRequest $request): JsonResponse
    {
        $settings = DisplaySetting::singleton();

        // Update scalar fields
        $settings->update($request->only([
            'columns',
            'interval_seconds',
            'auto_slide',
            'is_public',
        ]));

        // Handle token lifecycle
        if ($request->boolean('regenerate_token')) {
            // Regenerate always creates a fresh token and sets is_public = true
            $settings->generatePublicToken();
        } elseif ($request->has('is_public') && !$request->boolean('is_public')) {
            // Disabling public access invalidates the current URL
            $settings->revokePublicToken();
        }

        // Reload after possible token changes
        $settings->refresh();

        return response()->json([
            'message' => 'Display settings updated.',
            'data'    => $this->formatSettings($settings),
        ]);
    }

    // ─── Private Helpers ─────────────────────────────────────────────────────

    /**
     * Format settings per API_CONTRACT.md § Display Settings.
     * public_url is built from APP_URL + /display/{token}.
     */
    private function formatSettings(DisplaySetting $settings): array
    {
        $publicUrl = null;
        if ($settings->is_public && $settings->public_token) {
            $publicUrl = url("/display/{$settings->public_token}");
        }

        return [
            'columns'          => $settings->columns,
            'interval_seconds' => $settings->interval_seconds,
            'auto_slide'       => $settings->auto_slide,
            'is_public'        => $settings->is_public,
            'public_url'       => $publicUrl,
        ];
    }
}
