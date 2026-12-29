<?php

namespace App\Models;

use App\Models\Concerns\BelongsToInstitution;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SupportTicket extends Model
{
    use BelongsToInstitution;

    protected $fillable = ['university_id','user_id','student_id','reference','category','subject','status','assigned_to','closed_at'];

    protected $casts = ['closed_at' => 'datetime'];

    public const CATEGORIES = ['academic' => 'Academic', 'fees' => 'Fees & payments', 'records' => 'Records & documents', 'accommodation' => 'Accommodation', 'technical' => 'Account & technical', 'other' => 'Other'];
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function student(): BelongsTo { return $this->belongsTo(Student::class); }
    public function messages(): HasMany { return $this->hasMany(SupportTicketMessage::class)->oldest(); }
}
