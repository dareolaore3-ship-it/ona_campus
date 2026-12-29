<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Timetable extends Model
{
    use HasFactory;

    protected $fillable = [
        'course_id', 'lecturer_id', 'department_id', 'year', 'semester', 'academic_year',
        'day', 'start_time', 'end_time', 'venue', 'venue_id', 'entry_type', 'exam_date',
    ];

    protected $casts = [
        'exam_date' => 'date',
    ];

    public function course(): BelongsTo { return $this->belongsTo(Course::class); }
    public function lecturer(): BelongsTo { return $this->belongsTo(Lecturer::class); }
    public function department(): BelongsTo { return $this->belongsTo(Department::class); }
    public function venueModel(): BelongsTo { return $this->belongsTo(Venue::class, 'venue_id'); }

    public function slotLabel(): string { return substr((string) $this->start_time, 0, 5) . '–' . substr((string) $this->end_time, 0, 5); }
}
