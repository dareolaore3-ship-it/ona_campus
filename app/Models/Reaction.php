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

    public static function toggleReaction(string $type, Model $model, int $userId): self|bool
    {
        $existing = self::where([
            'reactable_id' => $model->id,
            'reactable_type' => get_class($model),
            'user_id' => $userId,
        ])->first();

        if ($existing) {
            $existing->delete();
            return false;
        }

        return self::create([
            'reactable_id' => $model->id,
            'reactable_type' => get_class($model),
            'user_id' => $userId,
            'type' => $type,
        ]);
    }
}