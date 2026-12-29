<?php

namespace App\Models;

use App\Models\Concerns\BelongsToInstitution;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Document extends Model
{
    use BelongsToInstitution;

    protected $fillable = ['university_id','student_id','uploaded_by','title','category','visibility','file_path','original_name','mime','size'];

    protected $casts = [];

    public const CATEGORIES = ['policy' => 'Policy', 'handbook' => 'Handbook', 'form' => 'Form', 'letter' => 'Letter', 'record' => 'Student record', 'other' => 'Other'];
    public const VISIBILITY = ['staff' => 'Staff only', 'student' => 'The student (and verified parents)', 'community' => 'Everyone at the institution'];
    public function student(): BelongsTo { return $this->belongsTo(Student::class); }
    public function uploader(): BelongsTo { return $this->belongsTo(User::class, 'uploaded_by'); }
}
