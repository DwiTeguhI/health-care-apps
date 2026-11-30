<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeDoc extends Model
{
    use HasFactory;

    protected $table = 'employee_docs';

    protected $fillable = [
        'employee_id',
        'sip_number',
        'sip_doc',
        'certificate_degree',
        'certificate_competition1',
        'certificate_competition2',
        'certificate_competition3',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }
}
