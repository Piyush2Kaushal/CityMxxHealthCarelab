<?php

namespace App\Models;

use App\Traits\Activatable;
use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class WorkingHour extends Model
{
    use Activatable, LogsActivity;

    protected $fillable = ['day', 'day_index', 'hours', 'is_closed', 'is_active'];

    protected function casts(): array
    {
        return [
            'day_index' => 'integer',
            'is_closed' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function scopeOrdered($q)
    {
        return $q->orderBy('day_index');
    }
}
