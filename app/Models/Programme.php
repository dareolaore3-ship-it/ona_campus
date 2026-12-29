<?php

namespace App\Models;

use App\Models\Concerns\BelongsToInstitution;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Programme extends Model
{
    use BelongsToInstitution;

    protected $fillable = ['university_id', 'department_id', 'name', 'code', 'award', 'duration_years', 'description', 'admissions_open', 'is_active'];

    protected $casts = ['admissions_open' => 'boolean', 'is_active' => 'boolean', 'duration_years' => 'integer'];

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }

    public function courses(): HasMany
    {
        return $this->hasMany(Course::class);
    }
}
