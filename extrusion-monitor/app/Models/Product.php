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
        'item_name',
        'layer',
        'density',
        'thickness',
        'width',
        'is_active',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected $casts = [
        'layer'     => 'integer',
        'density'   => 'float',
        'thickness' => 'float',
        'width'     => 'float',
        'is_active' => 'boolean',
    ];

    // ─── Relationships ───────────────────────────────────────────────────────

    /**
     * Log-log mesin yang menggunakan produk ini.
     */
    public function machineLogs()
    {
        return $this->hasMany(MachineLog::class);
    }
}
