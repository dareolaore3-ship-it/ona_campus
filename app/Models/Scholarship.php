<?php

namespace App\Models;

use App\Models\Concerns\BelongsToInstitution;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Scholarship extends Model
{
    use BelongsToInstitution;

    protected $fillable = ['university_id','name','kind','value_type','value','criteria','is_active'];

    protected $casts = ['value' => 'decimal:2', 'is_active' => 'boolean'];

    public function awards(): HasMany { return $this->hasMany(ScholarshipAward::class); }
    /** Amount this scholarship takes off an invoice total (never more than the balance it applies to). */
    public function amountFor(float $base): float
    {
        $amount = $this->value_type === 'percent' ? round($base * min(100, (float) $this->value) / 100, 2) : (float) $this->value;
        return max(0, min($amount, $base));
    }
}
