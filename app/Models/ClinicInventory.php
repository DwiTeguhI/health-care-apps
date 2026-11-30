<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClinicInventory extends Model
{
    use HasFactory;

    protected $table = 'clinic_inventories';

    protected $fillable = [
        'medicine_id',
        'batch_number',
        'expired',
        'stock',
        'min_stock',
        'price_purchase',
        'price_sale',
        'date_create',
        'date_purchase',
    ];

    protected $casts = [
        'expired' => 'date',
        'date_create' => 'date',
        'date_purchase' => 'date',
        'price_purchase' => 'double',
        'price_sale' => 'double',
    ];

    public function medicine(): BelongsTo
    {
        return $this->belongsTo(ClinicMedicine::class, 'medicine_id');
    }

    public function adjustments(): HasMany
    {
        return $this->hasMany(ClinicStockAdjustment::class, 'inventory_id');
    }
}
