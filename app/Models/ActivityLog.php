<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'university_id',
        'action',
        'entity_type',
        'entity_id',
        'description',
        'old_values',
        'new_values',
        'ip_address',
        'user_agent',
        'severity',
    ];

    protected $casts = [
        'old_values' => 'json',
        'new_values' => 'json',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeRecent($query, int $limit = 50)
    {
        return $query->latest()->limit($limit);
    }

    public function scopeByUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }

    public function scopeByAction($query, string $action)
    {
        return $query->where('action', $action);
    }

    public function scopeBySeverity($query, string $severity)
    {
        return $query->where('severity', $severity);
    }

    public function scopeToday($query)
    {
        return $query->whereDate('created_at', today());
    }

    public function getSeverityColor(): string
    {
        return match($this->severity) {
            'critical' => 'danger',
            'error' => 'danger',
            'warning' => 'warning',
            'info' => 'info',
            default => 'secondary',
        };
    }

    public function getActionIcon(): string
    {
        return match($this->action) {
            'created' => 'plus-circle',
            'updated' => 'pencil',
            'deleted' => 'trash',
            'login' => 'login',
            'logout' => 'logout',
            'viewed' => 'eye',
            'exported' => 'download',
            'imported' => 'upload',
            default => 'information-circle',
        };
    }

    public static function log(string $action, ?string $description = null, array $data = []): self
    {
        return self::create(array_merge([
            'action' => $action,
            'description' => $description,
            'user_id' => auth()->id(),
            'university_id' => auth()->user()?->university_id,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'severity' => 'info',
        ], $data));
    }

    public function getTimeAgo(): string
    {
        return $this->created_at->diffForHumans();
    }
}