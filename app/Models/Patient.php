<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Patient extends Model
{
    use HasFactory;

    protected $table = 'patients';

    protected $fillable = [
        'userid',
        'medical_number',
        'full_name',
        'identity_number',
        'alias',
        'birthdate',
        'religion',
        'marital',
        'education_level',
        'gender',
        'phone_number',
        'email',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'userid');
    }

    public function contacts(): HasMany
    {
        return $this->hasMany(PatientContact::class, 'patient_id');
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(PatientAddress::class, 'patient_id');
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class, 'patient_id');
    }
}
