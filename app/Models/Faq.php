<?php

namespace App\Models;

use App\Traits\Activatable;
use App\Traits\HasSortOrder;
use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Faq extends Model
{
    use SoftDeletes, HasSortOrder, Activatable, LogsActivity;

    protected $fillable = ['page', 'question', 'answer', 'is_active', 'sort_order'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'sort_order' => 'integer'];
    }

    public function scopeForPage(Builder $q, string $page): Builder
    {
        return $q->where('page', $page);
    }

    public function scopeSearch(Builder $q, ?string $term): Builder
    {
        if (blank($term)) {
            return $q;
        }
        return $q->where(fn ($s) => $s->where('question', 'like', "%{$term}%")
                                      ->orWhere('answer', 'like', "%{$term}%"));
    }
}
