<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $fillable = [
        'group', 'key', 'value', 'type', 'label', 'hint', 'is_public', 'sort_order',
    ];

    protected function casts(): array
    {
        return ['is_public' => 'boolean', 'sort_order' => 'integer'];
    }

    public const CACHE_KEY = 'settings.all';

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::CACHE_KEY));
    }

    /** Value cast to its declared PHP type. */
    public function getTypedValueAttribute(): mixed
    {
        return match ($this->type) {
            'boolean' => filter_var($this->value, FILTER_VALIDATE_BOOLEAN),
            'integer' => (int) $this->value,
            'json'    => json_decode($this->value ?? '[]', true),
            default   => $this->value,
        };
    }

    /** Read a single setting (cached). */
    public static function get(string $key, mixed $default = null): mixed
    {
        $all = static::allCached();
        return $all[$key] ?? $default;
    }

    public static function set(string $key, mixed $value): void
    {
        $setting = static::where('key', $key)->first();
        if (! $setting) {
            return;
        }
        $setting->value = is_array($value) ? json_encode($value) : $value;
        $setting->save();
    }

    /** key => typed value map, cached for 24h and busted on save. */
    public static function allCached(): array
    {
        return Cache::remember(self::CACHE_KEY, now()->addDay(), function () {
            return static::all()
                ->mapWithKeys(fn (self $s) => [$s->key => $s->typed_value])
                ->toArray();
        });
    }

    public function scopePublic($q)
    {
        return $q->where('is_public', true);
    }
}
