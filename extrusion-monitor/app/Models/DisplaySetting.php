<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DisplaySetting extends Model
{
    use HasFactory;

    /**
     * Tabel ini hanya punya satu baris dengan id = 1.
     * Gunakan DisplaySetting::first() atau DisplaySetting::find(1).
     */

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'columns',
        'interval_seconds',
        'auto_slide',
        'is_public',
        'public_token',
        'ticker_speed',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected $casts = [
        'columns'          => 'integer',
        'interval_seconds' => 'integer',
        'auto_slide'       => 'boolean',
        'is_public'        => 'boolean',
    ];

    // ─── Helpers ─────────────────────────────────────────────────────────────

    /**
     * Ambil atau buat baris setting tunggal (singleton pattern).
     * Selalu gunakan ini daripada query langsung.
     */
    public static function singleton(): self
    {
        return static::firstOrCreate(
            ['id' => 1],
            [
                'columns'          => 2,
                'interval_seconds' => 10,
                'auto_slide'       => true,
                'is_public'        => false,
                'public_token'     => null,
            ]
        );
    }

    /**
     * Generate token publik baru dan simpan ke DB.
     */
    public function generatePublicToken(): string
    {
        $token = bin2hex(random_bytes(32));
        $this->update([
            'public_token' => $token,
            'is_public'    => true,
        ]);
        return $token;
    }

    /**
     * Revoke token publik.
     */
    public function revokePublicToken(): void
    {
        $this->update([
            'public_token' => null,
            'is_public'    => false,
        ]);
    }
}
