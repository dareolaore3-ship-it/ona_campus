<?php

namespace App\Models;

use App\Models\Concerns\BelongsToInstitution;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeeStructure extends Model
{
    use BelongsToInstitution;

    protected $fillable = ['university_id', 'fee_category_id', 'programme_id', 'department_id', 'level', 'academic_year', 'semester', 'amount', 'due_date'];

    protected $casts = ['amount' => 'decimal:2', 'due_date' => 'date'];

    public function category(): BelongsTo
    {
        return $this->belongsTo(FeeCategory::class, 'fee_category_id');
    }

    public function programme(): BelongsTo
    {
        return $this->belongsTo(Programme::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function appliesTo(Student $student): bool
    {
        return ($this->programme_id === null || $this->programme_id === $student->programme_id)
            && ($this->department_id === null || $this->department_id === $student->department_id)
            && ($this->level === null || (string) $this->level === (string) $student->year);
    }
}
