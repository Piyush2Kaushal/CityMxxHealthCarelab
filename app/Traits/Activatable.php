<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;

/**
 * Enable/disable behaviour for content models.
 */
trait Activatable
{
    public function scopeActive(Builder $query): Builder
    {
        return $query->where($query->getModel()->getTable() . '.is_active', true);
    }

    public function scopeInactive(Builder $query): Builder
    {
        return $query->where($query->getModel()->getTable() . '.is_active', false);
    }

    public function toggleActive(): bool
    {
        $this->is_active = ! $this->is_active;
        $this->save();

        return $this->is_active;
    }
}
