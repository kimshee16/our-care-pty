<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HealthcareWorkerNote extends Model
{
    public const CARE_AREAS = [
        'disability' => 'Disability support',
        'aged_care' => 'Aged care',
        'both' => 'Both care areas',
    ];

    protected $table = 'hw_notes';

    protected $fillable = ['care_area', 'note', 'age_confirmed_at'];

    protected $casts = ['age_confirmed_at' => 'datetime'];
}
