<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Enrollment extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id',
        'course_id',
        'lecturer_id',
        'semester',
        'academic_year',
        'status',
        'enrollment_date',
        'completion_date',
        'approved_by',
        'approved_at',
        'decision_note',
        'hod_approved_by',
        'hod_approved_at',
    ];

    protected $casts = [
        'enrollment_date' => 'date',
        'completion_date' => 'date',
        'approved_at' => 'datetime',
        'hod_approved_at' => 'datetime',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function lecturer(): BelongsTo
    {
        return $this->belongsTo(Lecturer::class);
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'enrolled');
    }

    public function scopeCurrentSemester($query)
    {
        return $query->where('semester', '1')
            ->where('academic_year', now()->year . '-' . (now()->year + 1));
    }
}