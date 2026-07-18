<?php

namespace App\Models;

use App\Traits\Activatable;
use App\Traits\HasSortOrder;
use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Coupon extends Model
{
    use SoftDeletes, HasSortOrder, Activatable, LogsActivity;

    protected $fillable = [
        'code', 'title', 'description', 'badge', 'discount_type', 'discount_value',
        'valid_from', 'valid_till', 'usage_limit', 'used_count', 'is_active', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'valid_from'     => 'date',
            'valid_till'     => 'date',
            'discount_value' => 'decimal:2',
            'usage_limit'    => 'integer',
            'used_count'     => 'integer',
            'is_active'      => 'boolean',
            'sort_order'     => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(fn (self $c) => $c->code = strtoupper(trim($c->code)));
    }

    /** Only coupons a customer could actually redeem right now. */
    public function scopeRedeemable(Builder $q): Builder
    {
        return $q->where('is_active', true)
            ->where(fn ($s) => $s->whereNull('valid_from')->orWhereDate('valid_from', '<=', now()))
            ->where(fn ($s) => $s->whereNull('valid_till')->orWhereDate('valid_till', '>=', now()))
            ->where(fn ($s) => $s->whereNull('usage_limit')->orWhereColumn('used_count', '<', 'usage_limit'));
    }

    public function getIsExpiredAttribute(): bool
    {
        return $this->valid_till && $this->valid_till->isPast();
    }
}
