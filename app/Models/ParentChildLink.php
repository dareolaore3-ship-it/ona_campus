<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ParentChildLink extends Model
{
    use HasFactory;

    protected $fillable = ['parent_id', 'student_id', 'status', 'requested_at', 'approved_at', 'rejected_at', 'revoked_at'];
    protected $casts = ['requested_at' => 'datetime', 'approved_at' => 'datetime', 'rejected_at' => 'datetime', 'revoked_at' => 'datetime'];

    public function parent(): BelongsTo { return $this->belongsTo(ParentModel::class); }
    public function student(): BelongsTo { return $this->belongsTo(Student::class); }
}
