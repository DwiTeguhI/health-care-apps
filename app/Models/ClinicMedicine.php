<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClinicMedicine extends Model
{
    use HasFactory;

    protected $table = 'clinic_medicines';

    protected $fillable = [
        'name',
        'generic_name',
        'brand_name',
        'type_dosage',
        'strength_dosage',
        'unit',
        'description',
        'side_effects',
        'contraindications',
        'note',
        'use_prescription',
    ];

    protected $casts = [
        'use_prescription' => 'boolean',
    ];

    public function inventories(): HasMany
    {
        return $this->hasMany(ClinicInventory::class, 'medicine_id');
    }
}
