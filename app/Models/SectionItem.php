<?php

namespace App\Models;

use App\Traits\Activatable;
use App\Traits\HasSortOrder;
use Illuminate\Database\Eloquent\Model;

class SectionItem extends Model
{
    use HasSortOrder, Activatable;

    protected $fillable = [
        'section_id', 'title', 'body', 'icon', 'media_id', 'image_url',
        'is_active', 'sort_order',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'sort_order' => 'integer'];
    }

    public function section()
    {
        return $this->belongsTo(Section::class);
    }

    public function media()
    {
        return $this->belongsTo(Media::class);
    }

    public function getResolvedImageAttribute(): ?string
    {
        return $this->media?->url ?? $this->image_url;
    }
}
