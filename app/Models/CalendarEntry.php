<?php

namespace App\Models;

use App\Models\Concerns\BelongsToInstitution;
use Illuminate\Database\Eloquent\Model;

class CalendarEntry extends Model
{
    use BelongsToInstitution;

    public const CATEGORIES = ['academic' => 'Academic', 'registration' => 'Registration', 'examination' => 'Examination', 'holiday' => 'Holiday', 'event' => 'Event'];

    protected $fillable = ['university_id', 'academic_term_id', 'title', 'category', 'starts_on', 'ends_on', 'is_public'];

    protected $casts = ['starts_on' => 'date', 'ends_on' => 'date', 'is_public' => 'boolean'];
}
