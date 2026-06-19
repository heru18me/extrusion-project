<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HeaterValue extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'log_id',
        'heater_config_id',
        'temperature_celsius',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected $casts = [
        'temperature_celsius' => 'float',
    ];

    // ─── Relationships ───────────────────────────────────────────────────────

    /**
     * Log mesin yang memiliki nilai heater ini.
     */
    public function machineLog()
    {
        return $this->belongsTo(MachineLog::class, 'log_id');
    }

    /**
     * Konfigurasi zona heater yang bersangkutan.
     */
    public function heaterConfig()
    {
        return $this->belongsTo(HeaterConfig::class);
    }
}
