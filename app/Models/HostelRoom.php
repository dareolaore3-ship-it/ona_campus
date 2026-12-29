<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HostelRoom extends Model
{
    protected $fillable = ['hostel_id','number','capacity','annual_fee','is_available'];

    protected $casts = ['is_available' => 'boolean', 'annual_fee' => 'decimal:2'];

    public function hostel(): BelongsTo { return $this->belongsTo(Hostel::class); }
    public function allocations(): HasMany { return $this->hasMany(RoomAllocation::class); }
    public function occupants(string $academicYear): int { return $this->allocations()->where('academic_year', $academicYear)->whereNull('vacated_at')->count(); }
}
