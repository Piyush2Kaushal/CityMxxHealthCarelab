<?php

namespace App\Models;

use App\Traits\Activatable;
use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class Section extends Model
{
    use Activatable, LogsActivity;

    protected $fillable = [
        'page', 'key', 'label', 'eyebrow', 'heading', 'subheading', 'body',
        'cta_label', 'cta_url', 'media_id', 'image_url', 'extra',
        'is_active', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'extra'      => 'array',
            'is_active'  => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function media()
    {
        return $this->belongsTo(Media::class);
    }

    public function items()
    {
        return $this->hasMany(SectionItem::class)->orderBy('sort_order');
    }

    public function activeItems()
    {
        return $this->hasMany(SectionItem::class)->where('is_active', true)->orderBy('sort_order');
    }

    public function getResolvedImageAttribute(): ?string
    {
        return $this->media?->url ?? $this->image_url;
    }

    public function scopeForPage($q, string $page)
    {
        return $q->where('page', $page);
    }
}
