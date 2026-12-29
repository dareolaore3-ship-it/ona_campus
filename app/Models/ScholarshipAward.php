<?php

namespace App\Models;

use App\Models\Concerns\BelongsToInstitution;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ScholarshipAward extends Model
{
    use BelongsToInstitution;

    protected $fillable = ['university_id','scholarship_id','student_id','invoice_id','amount','awarded_by','note'];

    protected $casts = ['amount' => 'decimal:2'];

    public function scholarship(): BelongsTo { return $this->belongsTo(Scholarship::class); }
    public function student(): BelongsTo { return $this->belongsTo(Student::class); }
    public function invoice(): BelongsTo { return $this->belongsTo(Invoice::class); }
}
