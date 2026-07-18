<?php

namespace App\Models;

use App\Traits\Activatable;
use App\Traits\HasSortOrder;
use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Partner extends Model
{
    use SoftDeletes, HasSortOrder, Activatable, LogsActivity;

    protected $fillable = [
        'media_id', 'name', 'short_name', 'logo_url', 'points', 'reference_price',
        'show_on_home', 'show_on_about', 'is_active', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'points'          => 'array',
            'reference_price' => 'decimal:2',
            'show_on_home'    => 'boolean',
            'show_on_about'   => 'boolean',
            'is_active'       => 'boolean',
            'sort_order'      => 'integer',
        ];
    }

    public function media()
    {
        return $this->belongsTo(Media::class);
    }

    public function getResolvedLogoAttribute(): ?string
    {
        return $this->media?->url ?? $this->logo_url;
    }

    public function scopeOnHome($q)
    {
        return $q->where('show_on_home', true);
    }

    public function scopeOnAbout($q)
    {
        return $q->where('show_on_about', true);
    }
}
