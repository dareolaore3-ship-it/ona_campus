<?php

namespace App\Models;

use App\Models\Concerns\BelongsToInstitution;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AcademicSession extends Model
{
    use BelongsToInstitution;

    protected $fillable = ['university_id', 'name', 'code', 'starts_on', 'ends_on', 'is_current'];

    protected $casts = ['starts_on' => 'date', 'ends_on' => 'date', 'is_current' => 'boolean'];

    public function terms(): HasMany
    {
        return $this->hasMany(AcademicTerm::class)->orderBy('sequence');
    }
}
