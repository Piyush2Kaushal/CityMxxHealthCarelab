<?php

namespace App\Models;

use App\Traits\Activatable;
use App\Traits\HasSortOrder;
use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class LabTest extends Model
{
    use SoftDeletes, HasSortOrder, Activatable, LogsActivity;

    public const ASK_FOR_PRICE = 'Ask for price';

    protected $fillable = [
        'test_category_id', 'media_id', 'title', 'slug', 'price', 'price_suffix',
        'price_value', 'description', 'sample_type', 'purpose', 'image_url',
        'is_popular', 'is_active', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_popular'  => 'boolean',
            'is_active'   => 'boolean',
            'sort_order'  => 'integer',
            'price_value' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $t) {
            if (blank($t->slug)) {
                $t->slug = static::uniqueSlug($t->title, $t->id);
            }

            // Keep the numeric mirror in sync so we can sort/filter on price.
            $t->price_value = static::parsePrice($t->price);

            // "Ask for price" never carries a suffix — enforced at the model layer
            // so it can't drift no matter which controller writes the row.
            if (trim((string) $t->price) === self::ASK_FOR_PRICE) {
                $t->price_suffix = null;
            }
        });
    }

    /** "₹1,000" => 1000.00 ; "Ask for price" => null */
    public static function parsePrice(?string $price): ?float
    {
        if (blank($price)) {
            return null;
        }
        $digits = preg_replace('/[^0-9.]/', '', $price);
        return $digits === '' ? null : (float) $digits;
    }

    public static function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title);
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

    // ---- Relations ----
    public function category()
    {
        return $this->belongsTo(TestCategory::class, 'test_category_id');
    }

    public function media()
    {
        return $this->belongsTo(Media::class);
    }

    public function bookingRequests()
    {
        return $this->hasMany(BookingRequest::class);
    }

    // ---- Scopes ----
    public function scopePopular(Builder $q): Builder
    {
        return $q->where('is_popular', true);
    }

    public function scopeSearch(Builder $q, ?string $term): Builder
    {
        if (blank($term)) {
            return $q;
        }
        $term = trim($term);
        return $q->where(function (Builder $sub) use ($term) {
            $sub->where('title', 'like', "%{$term}%")
                ->orWhere('purpose', 'like', "%{$term}%")
                ->orWhere('sample_type', 'like', "%{$term}%")
                ->orWhere('description', 'like', "%{$term}%");
        });
    }

    public function scopeInCategory(Builder $q, int|string|null $category): Builder
    {
        if (blank($category)) {
            return $q;
        }
        return is_numeric($category)
            ? $q->where('test_category_id', (int) $category)
            : $q->whereHas('category', fn ($c) => $c->where('slug', $category));
    }

    /** Resolved image: uploaded media wins, external URL is the fallback. */
    public function getResolvedImageAttribute(): ?string
    {
        return $this->media?->url ?? $this->image_url;
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
