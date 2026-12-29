<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Reaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'reactable_id',
        'reactable_type',
        'user_id',
        'type',
    ];

    public function reactable(): MorphTo
    {
        return $this->morphTo();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeByType($query, string $type)
    {
        return $query->where('type', $type);
    }

    /** Reactions offered in the community UI: type => [label, Lucide icon]. */
    public const TYPES = [
        'like' => ['Like', 'thumbs-up'],
        'helpful' => ['Helpful', 'lightbulb'],
        'celebrate' => ['Celebrate', 'party-popper'],
    ];

    /**
     * Toggle ONE reaction type for a user on a discussion or reply. The unique index
     * (reactable, user, type) makes a double submit harmless.
     *
     * @return bool true when the reaction is now on, false when it was removed
     */
    public static function toggleReaction(string $type, Model $model, int $userId): bool
    {
        $key = ['reactable_id' => $model->getKey(), 'reactable_type' => $model->getMorphClass(), 'user_id' => $userId, 'type' => $type];
        $existing = self::where($key)->first();
        if ($existing) {
            $existing->delete();

            return false;
        }
        try {
            self::create($key);
        } catch (\Illuminate\Database\UniqueConstraintViolationException) {
            // A concurrent request already added it: it is on.
        }

        return true;
    }

    /**
     * Counts per type and the user's own reactions for a set of models of one class.
     *
     * @return array<int, array{counts: array<string, int>, mine: array<int, string>}>
     */
    public static function summaryFor(string $morphClass, array $ids, int $userId): array
    {
        $rows = self::where('reactable_type', $morphClass)->whereIn('reactable_id', $ids ?: [0])->get(['reactable_id', 'user_id', 'type']);
        $out = [];
        foreach ($ids as $id) {
            $mine = $rows->where('reactable_id', $id)->where('user_id', $userId)->pluck('type')->values()->all();
            $counts = [];
            foreach (array_keys(self::TYPES) as $type) {
                $counts[$type] = $rows->where('reactable_id', $id)->where('type', $type)->count();
            }
            $out[$id] = ['counts' => $counts, 'mine' => $mine];
        }

        return $out;
    }
}
