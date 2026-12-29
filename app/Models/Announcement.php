<?php

namespace App\Models;

use App\Models\Concerns\BelongsToInstitution;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Announcement extends Model
{
    use BelongsToInstitution, HasFactory;

    protected $fillable = [
        'user_id',
        'university_id',
        'title',
        'content',
        'type',
        'target_audience',
        'priority',
        'status',
        'publish_at',
        'expires_at',
        'attachments',
        'views',
        'is_featured',
        'is_public',
    ];

    protected $casts = [
        'publish_at' => 'datetime',
        'expires_at' => 'datetime',
        'attachments' => 'json',
        'views' => 'integer',
        'is_featured' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function university(): BelongsTo
    {
        return $this->belongsTo(University::class);
    }

    public function scopePublished($query)
    {
        return $query->where('status', 'published')
            ->where(function ($q) {
                $q->whereNull('publish_at')
                  ->orWhere('publish_at', '<=', now());
            })
            ->where(function ($q) {
                $q->whereNull('expires_at')
                  ->orWhere('expires_at', '>', now());
            });
    }

    public function scopeForUniversity($query, int $universityId)
    {
        return $query->where('university_id', $universityId);
    }

    public function scopeByAudience($query, string $audience)
    {
        return $query->where(function ($q) use ($audience) {
            $q->where('target_audience', 'all')
              ->orWhere('target_audience', $audience);
        });
    }

    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true);
    }

    public function scopeByPriority($query, string $priority)
    {
        return $query->where('priority', $priority);
    }

    public function publish(): void
    {
        $this->update(['status' => 'published', 'publish_at' => now()]);
    }

    public function archive(): void
    {
        $this->update(['status' => 'archived']);
    }

    public function incrementViews(): void
    {
        $this->increment('views');
    }

    public function getPriorityColor(): string
    {
        return match($this->priority) {
            'urgent' => 'danger',
            'high' => 'warning',
            'normal' => 'info',
            'low' => 'secondary',
            default => 'secondary',
        };
    }

    public function getTypeColor(): string
    {
        return match($this->type) {
            'general' => 'primary',
            'academic' => 'success',
            'administrative' => 'warning',
            'event' => 'info',
            'urgent' => 'danger',
            default => 'secondary',
        };
    }

    public function isExpired(): bool
    {
        return $this->expires_at && $this->expires_at->isPast();
    }

    public function getExcerpt(int $length = 200): string
    {
        return \Str::limit(strip_tags($this->content), $length);
    }

    public function getTimeAgo(): string
    {
        return $this->created_at->diffForHumans();
    }
}
