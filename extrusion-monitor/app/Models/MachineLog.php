<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MachineLog extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'machine_id',
        'operator_id',
        'product_id',
        'customer_id',
        'shift',
        'machine_status',
        'off_note',
        'rpm',
        'line_speed',
        'blower_hz',
        'stabilizer_size',
        'output_kg_hr',
        'yield_value',
        'bur_value',
        'snapshot_max_rpm',
        'snapshot_max_speed',
        'snapshot_max_blower',
        'snapshot_die_head',
        'logged_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected $casts = [
        'shift'          => 'integer',
        'machine_status' => 'boolean',
        'rpm'            => 'float',
        'line_speed'     => 'float',
        'blower_hz'      => 'float',
        'stabilizer_size'   => 'float',
        'output_kg_hr'      => 'float',
        'yield_value'       => 'float',
        'bur_value'         => 'float',
        'snapshot_max_rpm'  => 'float',
        'snapshot_max_speed'=> 'float',
        'snapshot_max_blower' => 'float',
        'snapshot_die_head' => 'float',
        'logged_at'         => 'datetime',
    ];

    // ─── Relationships ───────────────────────────────────────────────────────

    /**
     * Mesin yang dicatat dalam log ini.
     */
    public function machine()
    {
        return $this->belongsTo(Machine::class);
    }

    /**
     * Operator yang membuat log ini.
     */
    public function operator()
    {
        return $this->belongsTo(User::class, 'operator_id');
    }

    /**
     * Customer snapshot saat log ini dibuat (null jika OFF).
     */
    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * Produk yang diproduksi saat log ini (null jika OFF).
     */
    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Nilai suhu heater yang direkam dalam log ini.
     */
    public function heaterValues()
    {
        return $this->hasMany(HeaterValue::class, 'log_id');
    }

    // ─── Scopes ──────────────────────────────────────────────────────────────

    /**
     * Scope: hanya log mesin yang ON.
     */
    public function scopeOn($query)
    {
        return $query->where('machine_status', true);
    }

    /**
     * Scope: hanya log mesin yang OFF.
     */
    public function scopeOff($query)
    {
        return $query->where('machine_status', false);
    }

    /**
     * Scope: filter berdasarkan shift.
     */
    public function scopeShift($query, int $shift)
    {
        return $query->where('shift', $shift);
    }
}
