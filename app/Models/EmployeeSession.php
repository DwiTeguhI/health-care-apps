<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeSession extends Model
{
    use HasFactory;

    protected $table = 'employee_sessions';

    const UPDATED_AT = null;

    protected $fillable = [
        'schedule_id',
        'start_time',
        'note',
    ];

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(EmployeeSchedule::class, 'schedule_id');
    }
}
