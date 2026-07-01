<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /**
     * POST /api/v1/auth/login
     * [throttle: 5/menit/IP]
     *
     * Autentikasi user dan kembalikan Sanctum token.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::where('operator_number', $request->operator_number)->first();

        // Cek kredensial
        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'message' => 'Invalid operator number or password.',
            ], 401);
        }

        // Cek akun aktif
        if (!$user->is_active) {
            return response()->json([
                'message' => 'Your account is inactive. Contact admin.',
            ], 403);
        }

        // Revoke token lama (single session) lalu buat baru
        $user->tokens()->delete();
        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => 'Signed in successfully.',
            'data'    => [
                'token' => $token,
                'user'  => $this->formatUser($user),
            ],
        ], 200);
    }

    /**
     * POST /api/v1/auth/logout
     * [auth:sanctum]
     *
     * Revoke token aktif saat ini.
     */
    public function logout(Request $request): JsonResponse
    {
        // Hanya hapus token yang sedang dipakai (bukan semua token)
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Signed out successfully.',
        ], 200);
    }

    /**
     * GET /api/v1/auth/me
     * [auth:sanctum]
     *
     * Kembalikan profil user yang sedang login,
     * termasuk working_duration dalam format "X tahun Y bulan".
     */
    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'data' => array_merge(
                $this->formatUser($user),
                ['working_duration' => $this->formatWorkingDuration($user)]
            ),
        ], 200);
    }

    /**
     * POST /api/v1/auth/verify-password
     * [auth:sanctum]
     *
     * Verifikasi password user yang sedang login.
     * Digunakan oleh Flutter saat unlock Session Lock Screen.
     */
    public function verifyPassword(Request $request): JsonResponse
    {
        $request->validate([
            'password' => ['required', 'string'],
        ]);

        $valid = Hash::check($request->password, $request->user()->password);

        if ($valid) {
            return response()->json([
                'message' => 'Password verified.',
                'data'    => ['verified' => true],
            ], 200);
        }

        return response()->json([
            'message' => 'Incorrect password. Try again.',
            'data'    => ['verified' => false],
        ], 401);
    }

    // ─── Private Helpers ─────────────────────────────────────────────────────

    /**
     * Format data user sesuai API_CONTRACT.md (login & me response).
     */
    private function formatUser(User $user): array
    {
        return [
            'id'              => $user->id,
            'name'            => $user->name,
            'operator_number' => $user->operator_number,
            'role'            => $user->role,
            'position'        => $user->position,
            'department'      => $user->department,
            'date_joined'     => $user->date_joined?->toDateString(),
            'is_active'       => $user->is_active,
        ];
    }

    /**
     * Format working_duration from date_joined.
     * Examples: "4 years 5 months", "8 months", null if date_joined is empty.
     */
    private function formatWorkingDuration(User $user): ?string
    {
        if (!$user->date_joined) {
            return null;
        }

        $now    = now();
        $joined = $user->date_joined->copy()->startOfDay();

        $years  = (int) $joined->diffInYears($now);
        $months = (int) $joined->copy()->addYears($years)->diffInMonths($now);

        if ($years > 0 && $months > 0) {
            return "{$years} years {$months} months";
        }

        if ($years > 0) {
            return "{$years} years";
        }

        return "{$months} months";
    }
}
