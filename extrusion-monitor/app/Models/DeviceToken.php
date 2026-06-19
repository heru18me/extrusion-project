<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DeviceToken extends Model
{
    use HasFactory;

    /**
     * Indicates that the model only has a created_at timestamp.
     * (Sesuai skema: hanya ada created_at, tidak ada updated_at)
     */
    public $timestamps = false;
    protected $dates = ['created_at', 'last_used_at'];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'machine_id',
        'name',
        'token',   // disimpan sebagai SHA256 hash
        'is_active',
        'last_used_at',
        'created_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'token', // jangan expose hash ke response
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected $casts = [
        'is_active'    => 'boolean',
        'last_used_at' => 'datetime',
        'created_at'   => 'datetime',
    ];

    // ─── Relationships ───────────────────────────────────────────────────────

    /**
     * Mesin yang dimiliki token ini.
     */
    public function machine()
    {
        return $this->belongsTo(Machine::class);
    }

    // ─── Helpers ─────────────────────────────────────────────────────────────

    /**
     * Hash plain token menggunakan SHA256.
     * Digunakan saat generate dan verifikasi token.
     */
    public static function hashToken(string $plainToken): string
    {
        return hash('sha256', $plainToken);
    }
}
