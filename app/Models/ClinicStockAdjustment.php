<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClinicStockAdjustment extends Model
{
    use HasFactory;

    protected $table = 'clinic_stock_adjustments';

    const UPDATED_AT = null;

    protected $fillable = [
        'inventory_id',
        'type',
        'count',
        'note',
        'created_by',
    ];

    public function inventory(): BelongsTo
    {
        return $this->belongsTo(ClinicInventory::class, 'inventory_id');
    }
}
