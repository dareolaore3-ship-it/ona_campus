<?php

namespace App\Models;

use App\Models\Concerns\BelongsToInstitution;
use Illuminate\Database\Eloquent\Model;

class Venue extends Model
{
    use BelongsToInstitution;

    protected $fillable = ['university_id', 'name', 'capacity'];
}
