<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * CheckDeviceToken — Middleware untuk autentikasi ESP32
 * Diimplementasikan di Sprint 3.
 *
 * Alur:
 *  1. Ambil plain token dari header X-Device-Token
 *  2. Hash SHA256
 *  3. Cocokkan dengan device_tokens (is_active = true)
 *  4. Validasi machine_id di URL sesuai token
 *  5. Update last_used_at
 */
class CheckDeviceToken
{
    public function handle(Request $request, Closure $next): Response
    {
        // TODO: Implementasi lengkap di Sprint 3
        return $next($request);
    }
}
