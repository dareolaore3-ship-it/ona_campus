<?php

namespace App\Models;

use App\Models\Concerns\BelongsToInstitution;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RoomAllocation extends Model
{
    use BelongsToInstitution;

    protected $fillable = ['university_id','hostel_room_id','student_id','academic_year','allocated_by','vacated_at'];

    protected $casts = ['vacated_at' => 'datetime'];

    public function room(): BelongsTo { return $this->belongsTo(HostelRoom::class, 'hostel_room_id'); }
    public function student(): BelongsTo { return $this->belongsTo(Student::class); }
}
