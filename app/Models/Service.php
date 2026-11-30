<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Service extends Model
{
    use HasFactory;

    protected $table = 'services';

    protected $fillable = [
        'name',
        'base_price',
        'is_homecare_eligible',
        'homecare_travel_fee',
        'is_active',
    ];

    protected $casts = [
        'is_homecare_eligible' => 'boolean',
        'is_active' => 'boolean',
        'base_price' => 'decimal:2',
        'homecare_travel_fee' => 'decimal:2',
    ];

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class, 'service_id');
    }
}
