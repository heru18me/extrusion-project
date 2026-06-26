<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HeaterConfig extends Model
{
    use HasFactory;

    /**
     * Daftar nama zona yang valid.
     * Admin memilih kombinasi dari daftar ini per mesin.
     */
    public const VALID_ZONES = ['C1', 'C2', 'C3', 'C4', 'C5', 'AD', 'J', 'D1', 'D2', 'D3', 'D4', 'D5'];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'machine_id',
        'screw_name',
        'zone_name',
        'order_position',
        'is_active',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected $casts = [
        'order_position' => 'integer',
        'is_active'      => 'boolean',
    ];

    // ─── Relationships ───────────────────────────────────────────────────────

    /**
     * Mesin pemilik konfigurasi heater ini.
     */
    public function machine()
    {
        return $this->belongsTo(Machine::class);
    }

    /**
     * Nilai suhu yang tercatat di setiap log.
     */
    public function heaterValues()
    {
        return $this->hasMany(HeaterValue::class);
    }
}
