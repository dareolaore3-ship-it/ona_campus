<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    use HasFactory;

    protected $fillable = [
        'key',
        'value',
        'group',
        'type',
        'description',
        'is_public',
    ];

    protected $casts = [
        'is_public' => 'boolean',
    ];

    const CACHE_KEY = 'app_settings';
    const CACHE_TTL = 3600; // 1 hour

    public function scopeByGroup($query, string $group)
    {
        return $query->where('group', $group);
    }

    public function scopePublic($query)
    {
        return $query->where('is_public', true);
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        try {
            $settings = Cache::remember(self::CACHE_KEY, self::CACHE_TTL, function () {
                return self::all()->keyBy('key');
            });

            $setting = $settings->get($key);

            if (!$setting) {
                return $default;
            }

            return self::castValue($setting->value, $setting->type);
        } catch (\Exception $e) {
            return $default;
        }
    }

    public static function set(string $key, mixed $value, ?string $group = null, ?string $type = null): self
    {
        $type = $type ?? self::detectType($value);

        $setting = self::updateOrCreate(
            ['key' => $key],
            [
                'value' => is_array($value) ? json_encode($value) : (string) $value,
                'group' => $group ?? 'general',
                'type' => $type,
            ]
        );

        Cache::forget(self::CACHE_KEY);

        return $setting;
    }

    public static function getGroup(string $group): array
    {
        return self::byGroup($group)
            ->get()
            ->mapWithKeys(function ($setting) {
                return [$setting->key => self::castValue($setting->value, $setting->type)];
            })
            ->toArray();
    }

    public static function allSettings(): array
    {
        return Cache::remember(self::CACHE_KEY, self::CACHE_TTL, function () {
            return self::all()
                ->mapWithKeys(function ($setting) {
                    return [$setting->key => self::castValue($setting->value, $setting->type)];
                })
                ->toArray();
        });
    }

    public static function forget(string $key): void
    {
        self::where('key', $key)->delete();
        Cache::forget(self::CACHE_KEY);
    }

    public static function flush(): void
    {
        self::truncate();
        Cache::forget(self::CACHE_KEY);
    }

    private static function castValue(?string $value, string $type): mixed
    {
        if ($value === null) {
            return null;
        }

        return match($type) {
            'boolean' => filter_var($value, FILTER_VALIDATE_BOOLEAN),
            'integer' => (int) $value,
            'float' => (float) $value,
            'json', 'array' => json_decode($value, true),
            default => $value,
        };
    }

    private static function detectType(mixed $value): string
    {
        return match(gettype($value)) {
            'boolean' => 'boolean',
            'integer' => 'integer',
            'double' => 'float',
            'array' => 'json',
            default => 'string',
        };
    }
}