<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class IotSensorReading extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'machine_id',
        'rpm',
        'line_speed',
        'blower_hz',
        'heater_data',
        'recorded_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected $casts = [
        'rpm'         => 'float',
        'line_speed'  => 'float',
        'blower_hz'   => 'float',
        'heater_data' => 'array', // JSON: [{"zone":"C1","temp":180},...]
        'recorded_at' => 'datetime',
    ];

    // ─── Relationships ───────────────────────────────────────────────────────

    /**
     * Mesin yang mengirim data sensor ini.
     */
    public function machine()
    {
        return $this->belongsTo(Machine::class);
    }
}
