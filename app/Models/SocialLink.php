<?php

namespace App\Models;

use App\Traits\Activatable;
use App\Traits\HasSortOrder;
use Illuminate\Database\Eloquent\Model;

class SocialLink extends Model
{
    use HasSortOrder, Activatable;

    protected $fillable = ['platform', 'icon', 'url', 'is_active', 'sort_order'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'sort_order' => 'integer'];
    }
}
