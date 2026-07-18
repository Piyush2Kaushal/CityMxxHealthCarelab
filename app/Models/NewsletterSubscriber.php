<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class NewsletterSubscriber extends Model
{
    protected $fillable = [
        'email', 'is_subscribed', 'subscribed_at', 'unsubscribed_at', 'ip_address',
    ];

    protected function casts(): array
    {
        return [
            'is_subscribed'   => 'boolean',
            'subscribed_at'   => 'datetime',
            'unsubscribed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(fn (self $s) => $s->email = strtolower(trim($s->email)));
    }

    public function scopeSubscribed(Builder $q): Builder
    {
        return $q->where('is_subscribed', true);
    }

    public function scopeSearch(Builder $q, ?string $term): Builder
    {
        return blank($term) ? $q : $q->where('email', 'like', "%{$term}%");
    }
}
