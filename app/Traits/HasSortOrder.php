<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;

/**
 * Adds drag-and-drop reordering support to any model with a `sort_order` column.
 */
trait HasSortOrder
{
    protected static function bootHasSortOrder(): void
    {
        // New records go to the end of the list automatically.
        static::creating(function ($model) {
            if (is_null($model->sort_order)) {
                $model->sort_order = (int) static::max('sort_order') + 1;
            }
        });
    }

    public function scopeOrdered(Builder $query, string $direction = 'asc'): Builder
    {
        return $query->orderBy('sort_order', $direction)->orderBy('id', $direction);
    }

    /**
     * Persist a new order. $orderedIds is an array of primary keys in the desired order.
     * Runs as a single transaction so the list can never end up half-reordered.
     */
    public static function applyOrder(array $orderedIds): void
    {
        \DB::transaction(function () use ($orderedIds) {
            foreach (array_values($orderedIds) as $index => $id) {
                static::whereKey($id)->update(['sort_order' => $index + 1]);
            }
        });
    }
}
