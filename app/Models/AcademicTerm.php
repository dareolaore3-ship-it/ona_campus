<?php

namespace App\Models;

use App\Models\Concerns\BelongsToInstitution;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AcademicTerm extends Model
{
    use BelongsToInstitution;

    protected $fillable = ['university_id', 'academic_session_id', 'name', 'sequence', 'starts_on', 'ends_on', 'is_current', 'registration_open'];

    protected $casts = ['starts_on' => 'date', 'ends_on' => 'date', 'is_current' => 'boolean', 'registration_open' => 'boolean', 'sequence' => 'integer'];

    public function session(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class, 'academic_session_id');
    }

    /** Value stored in legacy `semester` columns. */
    public function semesterKey(): string
    {
        return (string) $this->sequence;
    }

    public function label(): string
    {
        return $this->name . ' · ' . ($this->session?->name ?? '');
    }
}
