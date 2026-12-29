<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A message sent through a public contact form. Platform enquiries have no
 * institution; enquiries sent from an institution's public page carry its id
 * and are visible only to that institution's administrators.
 */
class Enquiry extends Model
{
    public const STATUSES = ['new' => 'New', 'in_progress' => 'In progress', 'closed' => 'Closed'];

    protected $fillable = ['university_id', 'name', 'email', 'organisation', 'subject', 'message', 'status', 'responded_at', 'ip_hash'];

    protected $casts = ['responded_at' => 'datetime'];

    public function institution(): BelongsTo
    {
        return $this->belongsTo(University::class, 'university_id');
    }
}
