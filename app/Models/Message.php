<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Message extends Model
{
    use HasFactory;

    protected $fillable = [
        'sender_id',
        'receiver_id',
        'content',
        'subject',
        'type',
        'is_read',
        'read_at',
        'attachments',
        'is_archived',
    ];

    protected $casts = [
        'is_read' => 'boolean',
        'read_at' => 'datetime',
        'attachments' => 'json',
        'is_archived' => 'boolean',
    ];

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'receiver_id');
    }

    public function scopeUnread($query)
    {
        return $query->where('is_read', false);
    }

    public function scopeArchived($query)
    {
        return $query->where('is_archived', true);
    }

    public function scopeNotArchived($query)
    {
        return $query->where('is_archived', false);
    }

    public function scopeBetweenUsers($query, int $userId1, int $userId2)
    {
        return $query->where(function ($q) use ($userId1, $userId2) {
            $q->where('sender_id', $userId1)->where('receiver_id', $userId2);
        })->orWhere(function ($q) use ($userId1, $userId2) {
            $q->where('sender_id', $userId2)->where('receiver_id', $userId1);
        });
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

    public function archive(): void
    {
        $this->update(['is_archived' => true]);
    }

    public function unarchive(): void
    {
        $this->update(['is_archived' => false]);
    }

    public function getExcerpt(int $length = 100): string
    {
        return \Str::limit(strip_tags($this->content), $length);
    }

    public function getTimeAgo(): string
    {
        return $this->created_at->diffForHumans();
    }

    public static function getUnreadCount(int $userId): int
    {
        return self::where('receiver_id', $userId)
            ->where('is_read', false)
            ->where('is_archived', false)
            ->count();
    }

    public static function getConversation(int $userId1, int $userId2, int $limit = 50)
    {
        return self::betweenUsers($userId1, $userId2)
            ->notArchived()
            ->with(['sender', 'receiver'])
            ->orderBy('created_at', 'asc')
            ->limit($limit)
            ->get();
    }

    public static function send(int $senderId, int $receiverId, string $content, array $data = []): self
    {
        return self::create(array_merge([
            'sender_id' => $senderId,
            'receiver_id' => $receiverId,
            'content' => $content,
            'type' => 'direct',
            'is_read' => false,
        ], $data));
    }
}