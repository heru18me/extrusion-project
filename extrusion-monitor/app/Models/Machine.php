<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Machine extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'machine_number',
        'max_rpm',
        'max_line_speed',
        'max_blower_hz',
        'die_head_size',
        'is_active',
        'input_mode',
        // Sprint 18: target production metrics
        'target_output_per_shift',
        'target_yield',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected $casts = [
        'max_rpm'        => 'float',
        'max_line_speed' => 'float',
        'max_blower_hz'  => 'float',
        'die_head_size'  => 'float',
        'is_active'      => 'boolean',
        // Sprint 18: target production metrics
        'target_output_per_shift' => 'float',
        'target_yield'            => 'float',
    ];

    // ─── Relationships ───────────────────────────────────────────────────────

    /**
     * Zona heater yang terkonfigurasi untuk mesin ini.
     */
    public function heaterConfigs()
    {
        return $this->hasMany(HeaterConfig::class);
    }

    /**
     * Zona heater yang aktif saja (ordered by position).
     */
    public function activeHeaterConfigs()
    {
        return $this->hasMany(HeaterConfig::class)
            ->where('is_active', true)
            ->orderBy('order_position');
    }

    /**
     * Semua log produksi mesin ini.
     */
    public function machineLogs()
    {
        return $this->hasMany(MachineLog::class);
    }

    /**
     * Data sensor IoT terbaru (satu baris per mesin).
     */
    public function iotSensorReading()
    {
        return $this->hasOne(IotSensorReading::class);
    }

    /**
     * Log produksi terbaru mesin ini (by logged_at).
     */
    public function latestLog(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(MachineLog::class)->latestOfMany('logged_at');
    }

    /**
     * Token autentikasi device ESP32.
     */
    public function deviceTokens()
    {
        return $this->hasMany(DeviceToken::class);
    }

    // ─── Helpers ─────────────────────────────────────────────────────────────

    /**
     * Apakah mesin sudah dikonfigurasi (max values > 0).
     * Operator tidak bisa input log jika belum dikonfigurasi.
     */
    public function getIsConfiguredAttribute(): bool
    {
        return $this->max_rpm > 0
            && $this->max_line_speed > 0
            && $this->max_blower_hz > 0
            && $this->die_head_size > 0;
    }

    /**
     * Apakah mesin dalam mode IoT.
     */
    public function isIotMode(): bool
    {
        return $this->input_mode === 'iot';
    }
}
