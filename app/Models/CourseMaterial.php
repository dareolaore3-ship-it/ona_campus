<?php

namespace App\Models;

use App\Models\Concerns\BelongsToInstitution;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CourseMaterial extends Model
{
    use BelongsToInstitution;

    protected $fillable = ['university_id','course_id','uploaded_by','title','description','file_path','original_name','link_url'];

    protected $casts = [];

    public function course(): BelongsTo { return $this->belongsTo(Course::class); }
    public function uploader(): BelongsTo { return $this->belongsTo(User::class, 'uploaded_by'); }
}
