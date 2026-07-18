<?php

namespace App\Models;

use App\Traits\Activatable;
use App\Traits\HasSortOrder;
use Illuminate\Database\Eloquent\Model;

class MenuItem extends Model
{
    use HasSortOrder, Activatable;

    protected $fillable = [
        'location', 'label', 'url', 'open_in_new_tab', 'is_active', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'open_in_new_tab' => 'boolean',
            'is_active'       => 'boolean',
            'sort_order'      => 'integer',
        ];
    }

    public function scopeLocation($q, string $location)
    {
        return $q->where('location', $location);
    }
}
