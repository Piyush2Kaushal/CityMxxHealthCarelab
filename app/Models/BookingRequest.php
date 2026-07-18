<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class BookingRequest extends Model
{
    use SoftDeletes, LogsActivity;

    public const STATUSES = ['new', 'contacted', 'scheduled', 'completed', 'cancelled'];
    public const SOURCES  = ['contact_page', 'popup', 'hero', 'floating', 'test_modal', 'other'];

    protected $fillable = [
        'reference', 'name', 'mobile', 'email', 'message', 'lab_test_id',
        'preferred_date', 'source', 'status', 'admin_notes', 'handled_by',
        'handled_at', 'ip_address', 'user_agent',
    ];

    protected function casts(): array
    {
        return ['handled_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::creating(function (self $b) {
            $b->reference ??= static::generateReference();
        });
    }

    /**
     * BR-2026-00001 — sequential per year.
     * Wrapped in a lock so two simultaneous submissions can't collide.
     */
    public static function generateReference(): string
    {
        $year = now()->format('Y');

        return DB::transaction(function () use ($year) {
            $last = static::withTrashed()
                ->where('reference', 'like', "BR-{$year}-%")
                ->lockForUpdate()
                ->orderByDesc('id')
                ->value('reference');

            $next = $last ? ((int) substr($last, -5)) + 1 : 1;

            return sprintf('BR-%s-%05d', $year, $next);
        });
    }

    public function labTest()
    {
        return $this->belongsTo(LabTest::class);
    }

    public function handler()
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    // ---- Scopes ----
    public function scopeStatus(Builder $q, ?string $status): Builder
    {
        return blank($status) ? $q : $q->where('status', $status);
    }

    public function scopeSource(Builder $q, ?string $source): Builder
    {
        return blank($source) ? $q : $q->where('source', $source);
    }

    public function scopeSearch(Builder $q, ?string $term): Builder
    {
        if (blank($term)) {
            return $q;
        }
        $term = trim($term);
        return $q->where(fn (Builder $s) => $s
            ->where('reference', 'like', "%{$term}%")
            ->orWhere('name', 'like', "%{$term}%")
            ->orWhere('mobile', 'like', "%{$term}%")
            ->orWhere('email', 'like', "%{$term}%"));
    }

    public function scopeBetween(Builder $q, ?string $from, ?string $to): Builder
    {
        return $q->when($from, fn ($s) => $s->whereDate('created_at', '>=', $from))
                 ->when($to, fn ($s) => $s->whereDate('created_at', '<=', $to));
    }

    public function scopeNew(Builder $q): Builder
    {
        return $q->where('status', 'new');
    }
}
