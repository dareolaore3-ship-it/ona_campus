<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssignmentSubmission extends Model
{
    protected $fillable = ['assignment_id','student_id','body','file_path','original_name','submitted_at','is_late','score','feedback','graded_by','graded_at'];

    protected $casts = ['submitted_at' => 'datetime', 'graded_at' => 'datetime', 'is_late' => 'boolean', 'score' => 'decimal:2'];

    public function assignment(): BelongsTo { return $this->belongsTo(Assignment::class); }
    public function student(): BelongsTo { return $this->belongsTo(Student::class); }
}
