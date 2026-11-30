<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Employee extends Model
{
    use HasFactory;

    protected $table = 'employees';

    protected $fillable = [
        'userid',
        'full_name',
        'phone_number',
        'department',
        'specialist',
        'position',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'userid');
    }

    public function clinicDepartment(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'department');
    }

    public function doc(): HasOne
    {
        return $this->hasOne(EmployeeDoc::class, 'employee_id');
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(EmployeeSchedule::class, 'employee_id');
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class, 'employee_id');
    }
}
