<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    use HasFactory;

    protected $table = 'attendance';

    protected $fillable = [
        'student_id',
        'course_id',
        'lecturer_id',
        'date',
        'status',
        'remarks',
        'ip_address',
        'marked_at',
        'marked_by',
        'attendance_session_id',
    ];

    public function session(): BelongsTo
    {
        return $this->belongsTo(AttendanceSession::class, 'attendance_session_id');
    }

    public function corrections(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(AttendanceCorrection::class);
    }

    /**
     * Store the attendance day as a plain Y-m-d date on every database driver.
     * (SQLite otherwise stores "Y-m-d 00:00:00", which broke the one-record-
     * per-student-per-day lookups and created duplicates.)
     */
    protected function date(): \Illuminate\Database\Eloquent\Casts\Attribute
    {
        return \Illuminate\Database\Eloquent\Casts\Attribute::make(
            get: fn ($value) => $value === null ? null : \Illuminate\Support\Carbon::parse($value)->startOfDay(),
            set: fn ($value) => $value === null ? null : \Illuminate\Support\Carbon::parse($value)->toDateString(),
        );
    }

    protected $casts = [
        'marked_at' => 'datetime',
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

    public function scopeToday($query)
    {
        return $query->whereDate('date', today());
    }

    public function scopeThisWeek($query)
    {
        return $query->whereBetween('date', [now()->startOfWeek(), now()->endOfWeek()]);
    }

    public function scopeThisMonth($query)
    {
        return $query->whereMonth('date', now()->month)
            ->whereYear('date', now()->year);
    }

    public function getStatusColor(): string
    {
        return match($this->status) {
            'present' => 'success',
            'absent' => 'danger',
            'late' => 'warning',
            'excused' => 'info',
            'medical' => 'secondary',
            default => 'secondary',
        };
    }

    public function getStatusLabel(): string
    {
        return ucfirst($this->status);
    }
}