<?php

namespace App\Models;

use App\Models\Concerns\BelongsToInstitution;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Discussion extends Model
{
    use BelongsToInstitution, HasFactory;

    protected $fillable = [
        'user_id',
        'university_id',
        'title',
        'content',
        'category',
        'tags',
        'is_pinned',
        'is_announcement',
        'status',
        'views',
        'replies_count',
        'last_reply_at',
    ];

    protected $casts = [
        'tags' => 'json',
        'is_pinned' => 'boolean',
        'is_announcement' => 'boolean',
        'views' => 'integer',
        'replies_count' => 'integer',
        'last_reply_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function reactions(): MorphMany
    {
        return $this->morphMany(Reaction::class, 'reactable');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopePinned($query)
    {
        return $query->where('is_pinned', true);
    }

    public function scopeByCategory($query, string $category)
    {
        return $query->where('category', $category);
    }

    public function incrementViews(): void
    {
        $this->increment('views');
    }

    public function updateReplyCount(): void
    {
        $this->update([
            'replies_count' => $this->comments()->count(),
            'last_reply_at' => $this->comments()->latest()->value('created_at'),
        ]);
    }

    public function getCategoryColor(): string
    {
        return match($this->category) {
            'academic' => 'primary',
            'administrative' => 'warning',
            'social' => 'success',
            'career' => 'info',
            'help' => 'danger',
            default => 'secondary',
        };
    }

    public function getExcerpt(int $length = 150): string
    {
        return \Str::limit(strip_tags($this->content), $length);
    }

    public function isSolved(): bool
    {
        return $this->comments()->where('is_solution', true)->exists();
    }

    public function getTimeAgo(): string
    {
        return $this->created_at->diffForHumans();
    }

    /**
     * Discussions a user may see: their own institution's (enforced by the
     * tenant scope), or — for members without an institution — only the
     * platform-wide discussions that belong to no institution.
     * Super administrators see everything.
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isSuperAdmin()) {
            return $query;
        }

        return $user->university_id
            ? $query->where($this->qualifyColumn('university_id'), $user->university_id)
            : $query->whereNull($this->qualifyColumn('university_id'));
    }

    public static function getPopularTags(?User $user = null): array
    {
        // Previously selected a MySQL-only expression aliased `tag` and then read
        // `tags`, so popular tags were always empty. Portable across databases.
        return self::active()
            ->when($user, fn ($query) => $query->visibleTo($user))
            ->whereNotNull('tags')
            ->latest()
            ->limit(500)
            ->get(['tags'])
            ->pluck('tags')
            ->flatten()
            ->countBy()
            ->sortDesc()
            ->take(10)
            ->keys()
            ->toArray();
    }
}
