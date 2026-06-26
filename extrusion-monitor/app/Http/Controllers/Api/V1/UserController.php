<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\ResetPasswordRequest;
use App\Http\Requests\User\StoreUserRequest;
use App\Http\Requests\User\UpdateUserRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    /**
     * GET /api/v1/operators
     * [operator|admin]
     *
     * List semua operator aktif (role = operator).
     * Flutter gunakan ini untuk dropdown pilih operator di form log.
     */
    public function operators(): JsonResponse
    {
        $operators = User::where('role', 'operator')
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return response()->json([
            'data' => $operators->map(fn($u) => $this->formatUser($u)),
        ]);
    }

    /**
     * GET /api/v1/operators/{id}
     * [operator|admin]
     *
     * Detail satu operator, termasuk working_duration.
     */
    public function showOperator(int $id): JsonResponse
    {
        $user = User::where('role', 'operator')->findOrFail($id);

        return response()->json([
            'data' => array_merge(
                $this->formatUser($user),
                ['working_duration' => $this->formatWorkingDuration($user)]
            ),
        ]);
    }

    /**
     * POST /api/v1/users
     * [admin]
     *
     * Buat user baru (admin atau operator).
     */
    public function store(StoreUserRequest $request): JsonResponse
    {
        $user = User::create([
            'name'            => $request->name,
            'operator_number' => $request->operator_number,
            'password'        => Hash::make($request->password),
            'role'            => $request->role,
            'position'        => $request->position,
            'department'      => $request->department,
            'date_joined'     => $request->date_joined,
            'is_active'       => $request->boolean('is_active', true),
        ]);

        return response()->json([
            'message' => "User {$user->name} created successfully.",
            'data'    => $this->formatUser($user),
        ], 201);
    }

    /**
     * PUT /api/v1/users/{id}
     * [admin]
     *
     * Update data user (tidak termasuk password — gunakan endpoint terpisah).
     */
    public function update(UpdateUserRequest $request, int $id): JsonResponse
    {
        $user = User::findOrFail($id);

        $user->update($request->only([
            'name',
            'operator_number',
            'role',
            'position',
            'department',
            'date_joined',
        ]));

        return response()->json([
            'message' => "User {$user->name} updated.",
            'data'    => $this->formatUser($user),
        ]);
    }

    /**
     * PATCH /api/v1/users/{id}/toggle
     * [admin]
     *
     * Aktifkan / nonaktifkan user.
     * Saat dinonaktifkan, seluruh Sanctum token user dihapus (paksa logout).
     */
    public function toggle(int $id): JsonResponse
    {
        $user = User::findOrFail($id);

        $newStatus = !$user->is_active;
        $user->update(['is_active' => $newStatus]);

        // Paksa logout saat dinonaktifkan — revoke semua token Sanctum
        if (!$newStatus) {
            $user->tokens()->delete();
        }

        $statusText = $newStatus ? 'activated' : 'deactivated';

        return response()->json([
            'message' => "User {$user->name} {$statusText}.",
            'data'    => $this->formatUser($user),
        ]);
    }

    /**
     * DELETE /api/v1/users/{id}
     * [admin]
     *
     * Hard delete user.
     * Tolak 422 jika user sudah memiliki machine_logs (onDelete:restrict per CONTEXT.md).
     * Admin harus nonaktifkan user tersebut, bukan menghapus.
     */
    public function destroy(int $id): JsonResponse
    {
        $user = User::findOrFail($id);

        // Guard: cek apakah user punya machine_logs
        if ($user->machineLogs()->exists()) {
            return response()->json([
                'message' => 'Cannot delete user with existing records. Deactivate instead.',
                'errors'  => [
                    'user' => ['Cannot delete user with existing records. Deactivate instead.'],
                ],
            ], 422);
        }

        $name = $user->name;
        $user->tokens()->delete(); // Hapus semua token sebelum delete
        $user->delete();

        return response()->json([
            'message' => "User {$name} deleted successfully.",
        ]);
    }

    /**
     * PUT /api/v1/users/{id}/password
     * [admin]
     *
     * Reset password user oleh admin.
     * Tidak perlu password lama — admin privilege.
     */
    public function resetPassword(ResetPasswordRequest $request, int $id): JsonResponse
    {
        $user = User::findOrFail($id);

        $user->update([
            'password' => Hash::make($request->password),
        ]);

        // Revoke semua token lama agar user login ulang dengan password baru
        $user->tokens()->delete();

        return response()->json([
            'message' => "Password {$user->name} has been reset.",
        ]);
    }

    // ─── Private Helpers ─────────────────────────────────────────────────────

    /**
     * Format user sesuai API_CONTRACT.md.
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
     * Format working_duration dari date_joined hingga sekarang.
     * Format: "4 years 5 months", "8 months", atau null jika tidak ada date_joined.
     * Konsisten dengan AuthController::formatWorkingDuration().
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
