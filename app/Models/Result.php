<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Result extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id',
        'course_id',
        'lecturer_id',
        'semester',
        'academic_year',
        'assignment_score',
        'midterm_score',
        'final_score',
        'practical_score',
        'ca_score',
        'exam_score',
        'total_score',
        'grade',
        'credit_hours',
        'grade_points',
        'status',
        'remarks',
        'published_at',
        'approval_stage',
        'grading_scale_id',
        'submitted_at',
        'approved_by',
        'approved_at',
        'published_by',
        'review_note',
        'hod_approved_by',
        'hod_approved_at',
        'faculty_approved_by',
        'faculty_approved_at',
    ];

    protected $casts = [
        'assignment_score' => 'decimal:2',
        'midterm_score' => 'decimal:2',
        'final_score' => 'decimal:2',
        'practical_score' => 'decimal:2',
        'total_score' => 'decimal:2',
        'grade_points' => 'decimal:2',
        'published_at' => 'datetime',
        'ca_score' => 'decimal:2',
        'exam_score' => 'decimal:2',
        'submitted_at' => 'datetime',
        'approved_at' => 'datetime',
    ];

    public function corrections(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ResultCorrection::class);
    }

    public function gradingScale(): BelongsTo
    {
        return $this->belongsTo(GradingScale::class);
    }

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

    public function scopePublished($query)
    {
        return $query->where('status', 'published');
    }

    public function scopeCurrentSemester($query)
    {
        return $query->where('semester', '1')
            ->where('academic_year', now()->year . '-' . (now()->year + 1));
    }

    /**
     * Total from the gradebook split (CA + exam). The averaged four-component total is
     * only a fallback for historical rows from the retired quick-entry page that were
     * never moved into gradebook fields.
     */
    public function calculateTotal(): void
    {
        if ($this->ca_score !== null || $this->exam_score !== null) {
            $this->total_score = round((float) $this->ca_score + (float) $this->exam_score, 2);
            $this->calculateGrade();

            return;
        }

        $total = 0;
        $count = 0;
        foreach (['assignment_score', 'midterm_score', 'final_score', 'practical_score'] as $component) {
            if ($this->{$component} !== null) {
                $total += $this->{$component};
                $count++;
            }
        }

        $this->total_score = $count > 0 ? round($total / $count, 2) : null;
        $this->calculateGrade();
    }

    public function calculateGrade(): void
    {
        $score = $this->total_score ?? 0;

        // Institution grading policy first; the legacy bands below apply only to
        // institutions that have not configured a grading scale yet.
        $scale = app(\App\Services\Academic\GradingService::class)->scaleForCourse($this->course_id);
        if ($scale && ($band = $scale->gradeFor((float) $score))) {
            $this->grade = $band['grade'];
            $this->grade_points = $band['points'];
            $this->grading_scale_id = $scale->id;

            return;
        }

        $gradeData = match(true) {
            $score >= 70 => ['A', 4.0],
            $score >= 60 => ['B', 3.0],
            $score >= 50 => ['C', 2.0],
            $score >= 45 => ['D', 1.0],
            $score >= 40 => ['E', 0.5],
            default => ['F', 0.0],
        };

        $this->grade = $gradeData[0];
        $this->grade_points = $gradeData[1];
    }

    public function getGradeColor(): string
    {
        return match($this->grade) {
            'A' => 'success',
            'B' => 'info',
            'C' => 'primary',
            'D' => 'warning',
            'E', 'F' => 'danger',
            default => 'secondary',
        };
    }

    public function isPassing(): bool
    {
        return ($this->grade_points ?? 0) >= 2.0;
    }

    public static function getGradeFromScore(float $score): array
    {
        return match(true) {
            $score >= 70 => ['grade' => 'A', 'points' => 4.0, 'class' => 'success'],
            $score >= 60 => ['grade' => 'B', 'points' => 3.0, 'class' => 'info'],
            $score >= 50 => ['grade' => 'C', 'points' => 2.0, 'class' => 'primary'],
            $score >= 45 => ['grade' => 'D', 'points' => 1.0, 'class' => 'warning'],
            $score >= 40 => ['grade' => 'E', 'points' => 0.5, 'class' => 'warning'],
            default => ['grade' => 'F', 'points' => 0.0, 'class' => 'danger'],
        };
    }
}
