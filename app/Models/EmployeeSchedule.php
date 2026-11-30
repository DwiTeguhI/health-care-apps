<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EmployeeSchedule extends Model
{
    use HasFactory;

    protected $table = 'employee_schedules';

    // schedules only has created_at
    const UPDATED_AT = null;

    protected $fillable = [
        'employee_id',
        'type',
        'shift_date',
        'start_time',
        'end_time',
        'max_session',
        'per_session',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(EmployeeSession::class, 'schedule_id');
    }
}
