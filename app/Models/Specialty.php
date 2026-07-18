<?php

namespace App\Models;

use App\Traits\Activatable;
use App\Traits\HasSortOrder;
use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Specialty extends Model
{
    use SoftDeletes, HasSortOrder, Activatable, LogsActivity;

    protected $table = 'specialties';

    protected $fillable = [
        'media_id', 'title', 'description', 'image_url', 'is_active', 'sort_order',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'sort_order' => 'integer'];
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
