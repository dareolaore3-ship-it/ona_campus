<?php

namespace App\Models;

use App\Models\Concerns\BelongsToInstitution;
use Illuminate\Database\Eloquent\Model;

class FeeCategory extends Model
{
    use BelongsToInstitution;

    protected $fillable = ['university_id', 'name', 'description', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];
}
