<?php

namespace App\Http\Middleware;

use App\Models\DeviceToken;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * CheckDeviceToken — Middleware untuk autentikasi ESP32
 *
 * Alur:
 *  1. Ambil plain token dari header X-Device-Token
 *  2. Hash SHA256
 *  3. Cocokkan dengan device_tokens (is_active = true)
 *  4. Validasi machine_id di URL sesuai dengan machine_id di token
 *  5. Update last_used_at
 */
class CheckDeviceToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $plainToken = $request->header('X-Device-Token');

        if (!$plainToken) {
            return response()->json([
                'message' => 'Device token is missing.',
            ], 401);
        }

        // Hash SHA256 dan cari token aktif di database
        $hashedToken = DeviceToken::hashToken($plainToken);

        $deviceToken = DeviceToken::where('token', $hashedToken)
            ->where('is_active', true)
            ->first();

        if (!$deviceToken) {
            return response()->json([
                'message' => 'Device token is invalid or inactive.',
            ], 401);
        }

        // Validasi machine_id di URL sesuai dengan token
        $machineIdFromRoute = (int) $request->route('machine_id');

        if ($machineIdFromRoute && $deviceToken->machine_id !== $machineIdFromRoute) {
            return response()->json([
                'message' => 'Device token does not match this machine.',
            ], 403);
        }

        // Update last_used_at setiap kali token digunakan
        $deviceToken->update(['last_used_at' => now()]);

        // Bind device token ke request agar tersedia di controller jika diperlukan
        $request->attributes->set('device_token', $deviceToken);

        return $next($request);
    }
}
