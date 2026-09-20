<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'customer_id',
        'item_name',
        'revision',
        'layer',
        'density',
        'thickness',
        'width',
        'length_per_roll',
        'plastic_type',
        // Sprint 18
        'target_bur_min',
        'is_active',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected $casts = [
        'layer'          => 'integer',
        'density'        => 'float',
        'thickness'      => 'float',
        'width'          => 'float',
        'length_per_roll'=> 'float',
        'target_bur_min' => 'float',
        'is_active'      => 'boolean',
    ];

    // ─── Relationships ───────────────────────────────────────────────────────

    /**
     * Customer pemilik produk ini.
     */
    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * Log-log mesin yang menggunakan produk ini.
     */
    public function machineLogs()
    {
        return $this->hasMany(MachineLog::class);
    }
}
