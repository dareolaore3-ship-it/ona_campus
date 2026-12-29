<?php

namespace App\Models;

use App\Models\Concerns\BelongsToInstitution;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Assignment extends Model
{
    use BelongsToInstitution;

    protected $fillable = ['university_id','course_id','created_by','title','instructions','due_at','max_score'];

    protected $casts = ['due_at' => 'datetime'];

    public function course(): BelongsTo { return $this->belongsTo(Course::class); }
    public function submissions(): HasMany { return $this->hasMany(AssignmentSubmission::class); }
    public function isOpen(): bool { return $this->due_at->isFuture(); }
}
