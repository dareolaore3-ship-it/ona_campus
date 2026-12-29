<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Comment extends Model
{
    use HasFactory;

    protected $fillable = [
        'discussion_id',
        'user_id',
        'parent_id',
        'content',
        'is_solution',
        'status',
        'likes_count',
    ];

    protected $casts = [
        'is_solution' => 'boolean',
        'likes_count' => 'integer',
    ];

    public function discussion(): BelongsTo
    {
        return $this->belongsTo(Discussion::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function replies(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function reactions(): MorphMany
    {
        return $this->morphMany(Reaction::class, 'reactable');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function markAsSolution(): void
    {
        $this->update(['is_solution' => true]);
    }

    public function incrementLikes(): void
    {
        $this->increment('likes_count');
    }

    public function getTimeAgo(): string
    {
        return $this->created_at->diffForHumans();
    }
}