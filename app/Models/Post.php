<?php

namespace App\Models;

use App\Models\Concerns\BelongsToInstitution;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Post extends Model
{
    use BelongsToInstitution;

    protected $fillable = ['university_id','author_id','type','title','slug','excerpt','body','image_path','image_credit','published_at'];

    protected $casts = ['published_at' => 'datetime'];

    public const TYPES = ['news' => 'News', 'campus_life' => 'Campus life'];

    public function author(): BelongsTo { return $this->belongsTo(User::class, 'author_id'); }

    public function scopePublished(Builder $q): Builder { return $q->whereNotNull('published_at')->where('published_at', '<=', now()); }

    public function typeLabel(): string { return self::TYPES[$this->type] ?? ucfirst($this->type); }

    public function imageUrl(): ?string
    {
        if (! $this->image_path) return null;
        return str_starts_with($this->image_path, 'images/') ? asset($this->image_path) : \Illuminate\Support\Facades\Storage::disk('public')->url($this->image_path);
    }
}
