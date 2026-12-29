<?php

namespace App\Models;

use App\Models\Concerns\BelongsToInstitution;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LibraryBook extends Model
{
    use BelongsToInstitution;

    protected $fillable = ['university_id','title','author','isbn','category','shelf','publication_year','copies_total','copies_available'];

    protected $casts = [];

    public function loans(): HasMany { return $this->hasMany(LibraryLoan::class); }
}
