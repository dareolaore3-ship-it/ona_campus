<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ParentChildLink extends Model
{
    use HasFactory;

    protected $fillable = ['parent_id', 'student_id', 'relationship', 'status', 'requested_at', 'approved_at', 'verified_at', 'verified_by', 'rejected_at', 'revoked_at'];
    protected $casts = ['requested_at' => 'datetime', 'approved_at' => 'datetime', 'verified_at' => 'datetime', 'rejected_at' => 'datetime', 'revoked_at' => 'datetime'];

    public const RELATIONSHIPS = ['mother' => 'Mother', 'father' => 'Father', 'guardian' => 'Guardian', 'sponsor' => 'Sponsor', 'other' => 'Other'];

    /**
     * A link grants access only when it is approved (by the student where the
     * institution asks for consent), verified by an institution administrator,
     * and not withdrawn. Every parent-facing query must go through this scope.
     */
    public function scopeActive(\Illuminate\Database\Eloquent\Builder $q): \Illuminate\Database\Eloquent\Builder
    {
        return $q->where($q->qualifyColumn('status'), 'approved')
            ->whereNotNull($q->qualifyColumn('verified_at'))
            ->whereNull($q->qualifyColumn('revoked_at'));
    }

    public function isActive(): bool
    {
        return $this->status === 'approved' && $this->verified_at !== null && $this->revoked_at === null;
    }

    public function verifier(): BelongsTo { return $this->belongsTo(User::class, 'verified_by'); }

    public function parent(): BelongsTo { return $this->belongsTo(ParentModel::class); }
    public function student(): BelongsTo { return $this->belongsTo(Student::class); }
}
