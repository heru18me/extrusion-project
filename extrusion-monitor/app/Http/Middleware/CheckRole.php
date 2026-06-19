<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    /**
     * Handle an incoming request.
     * Cek apakah user punya salah satu dari role yang diizinkan.
     *
     * Penggunaan di route:
     *   ->middleware('role:admin')           ← hanya admin
     *   ->middleware('role:admin,operator')  ← admin atau operator
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (!$user) {
            return response()->json(['message' => 'Your session has expired. Please sign in again.'], 401);
        }

        if (!in_array($user->role, $roles)) {
            return response()->json([
                'message' => "You don't have permission to do this.",
            ], 403);
        }

        if (!$user->is_active) {
            return response()->json([
                'message' => 'Your account is inactive. Contact admin.',
            ], 403);
        }

        return $next($request);
    }
}
