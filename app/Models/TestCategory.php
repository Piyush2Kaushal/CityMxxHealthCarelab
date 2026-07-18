<?php

namespace App\Models;

use App\Traits\Activatable;
use App\Traits\HasSortOrder;
use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class TestCategory extends Model
{
    use SoftDeletes, HasSortOrder, Activatable, LogsActivity;

    protected $fillable = ['name', 'slug', 'description', 'is_active', 'sort_order'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'sort_order' => 'integer'];
    }

    protected static function booted(): void
    {
        static::saving(function (self $c) {
            if (blank($c->slug)) {
                $c->slug = static::uniqueSlug($c->name, $c->id);
            }
        });
    }

    public static function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $i = 1;
        while (static::withTrashed()
            ->where('slug', $slug)
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
            ->exists()) {
            $slug = $base . '-' . $i++;
        }
        return $slug;
    }

    public function labTests()
    {
        return $this->hasMany(LabTest::class);
    }

    public function activeLabTests()
    {
        return $this->hasMany(LabTest::class)->where('is_active', true)->ordered();
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
