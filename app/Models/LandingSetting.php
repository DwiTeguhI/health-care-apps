<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LandingSetting extends Model
{
    use HasFactory;

    protected $table = 'landing_settings';

    // Only updated_at exists in raw sql definition, but timestamps is fine or we can customize.
    // In raw sql: updated_at timestamp default CURRENT_TIMESTAMP not null
    // Let's set public $timestamps = false; since there is no created_at.
    public $timestamps = false;

    protected $fillable = [
        'hero_title',
        'hero_subtitle',
        'about_us_text',
        'contact_phone',
        'contact_email',
        'clinic_address',
        'is_active',
        'updated_at',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];
}
