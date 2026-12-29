<?php

namespace App\Models;

use App\Models\Concerns\BelongsToInstitution;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Hostel extends Model
{
    use BelongsToInstitution;

    protected $fillable = ['university_id','name','gender','warden_name','notes'];

    protected $casts = [];

    public const GENDERS = ['male' => 'Male', 'female' => 'Female', 'mixed' => 'Mixed'];
    public function rooms(): HasMany { return $this->hasMany(HostelRoom::class); }
}
