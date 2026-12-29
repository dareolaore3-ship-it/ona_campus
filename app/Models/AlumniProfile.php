<?php

namespace App\Models;

use App\Models\Concerns\BelongsToInstitution;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AlumniProfile extends Model
{
    use BelongsToInstitution;

    protected $fillable = ['university_id', 'user_id', 'student_id', 'graduation_year', 'programme_name', 'current_role', 'organisation', 'city', 'bio', 'directory_consent', 'consented_at'];

    protected $casts = ['directory_consent' => 'boolean', 'consented_at' => 'datetime', 'graduation_year' => 'integer'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeListed($query)
    {
        return $query->where('directory_consent', true);
    }
}
