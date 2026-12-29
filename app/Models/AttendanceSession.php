<?php

namespace App\Models;

use App\Models\Concerns\BelongsToInstitution;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AttendanceSession extends Model
{
    use BelongsToInstitution;

    protected $fillable = ['university_id', 'course_id', 'lecturer_id', 'date', 'starts_at', 'topic', 'semester', 'academic_year', 'closed_at'];

    protected $casts = ['date' => 'date', 'closed_at' => 'datetime'];

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function lecturer(): BelongsTo
    {
        return $this->belongsTo(Lecturer::class);
    }

    public function records(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }
}
