<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ClinicProcedure extends Model
{
    use HasFactory;

    protected $table = 'clinic_procedures';

    protected $fillable = [
        'procedures',
        'detail',
        'price',
        'allow_homecare',
        'homecare_fee',
    ];

    protected $casts = [
        'allow_homecare' => 'boolean',
        'price' => 'double',
        'homecare_fee' => 'double',
    ];
}
