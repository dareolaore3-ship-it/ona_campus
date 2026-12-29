<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notification extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'title',
        'message',
        'type',
        'channel',
        'action_url',
        'action_text',
        'is_read',
        'read_at',
        'sender_id',
        'category',
        'dedupe_key',
        'metadata',
    ];

    protected $casts = [
        'is_read' => 'boolean',
        'read_at' => 'datetime',
        'metadata' => 'json',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function scopeUnread($query)
    {
        return $query->where('is_read', false);
    }

    public function scopeRecent($query, int $limit = 10)
    {
        return $query->latest()->limit($limit);
    }

    public function markAsRead(): void
    {
        if (!$this->is_read) {
            $this->update([
                'is_read' => true,
                'read_at' => now(),
            ]);
        }
    }

    public function getTypeIcon(): string
    {
        return match($this->type) {
            'success' => 'check-circle',
            'warning' => 'exclamation-triangle',
            'danger' => 'x-circle',
            'info' => 'information-circle',
            'announcement' => 'speakerphone',
            'message' => 'chat',
            'alert' => 'bell',
            default => 'bell',
        };
    }

    public function getTypeColor(): string
    {
        return match($this->type) {
            'success' => 'success',
            'warning' => 'warning',
            'danger' => 'danger',
            'info' => 'info',
            'announcement' => 'primary',
            'message' => 'secondary',
            'alert' => 'danger',
            default => 'info',
        };
    }

    public static function sendToUser(int $userId, string $title, string $message, array $data = []): self
    {
        return self::create(array_merge([
            'user_id' => $userId,
            'title' => $title,
            'message' => $message,
            'type' => 'info',
            'channel' => 'in_app',
        ], $data));
    }

    public static function sendToRole(string $roleSlug, string $title, string $message, array $data = []): void
    {
        $users = User::byRole($roleSlug)->active()->get();
        foreach ($users as $user) {
            self::sendToUser($user->id, $title, $message, $data);
        }
    }

    public static function sendToUsers(array $userIds, string $title, string $message, array $data = []): void
    {
        foreach ($userIds as $userId) {
            self::sendToUser($userId, $title, $message, $data);
        }
    }

    public function getTimeAgo(): string
    {
        return $this->created_at->diffForHumans();
    }

    public function getExcerpt(int $length = 60): string
    {
        return \Illuminate\Support\Str::limit($this->message ?? '', $length);
    }
}
