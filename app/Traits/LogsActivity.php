<?php

namespace App\Traits;

use App\Models\ActivityLog;
use Illuminate\Support\Facades\Auth;

/**
 * Writes an audit trail entry whenever a content model is created/updated/deleted.
 */
trait LogsActivity
{
    protected static function bootLogsActivity(): void
    {
        static::created(fn ($model) => $model->recordActivity('created'));
        static::updated(fn ($model) => $model->recordActivity('updated'));
        static::deleted(fn ($model) => $model->recordActivity('deleted'));
    }

    public function recordActivity(string $action, ?string $description = null): void
    {
        // Never let logging break the actual write.
        try {
            ActivityLog::create([
                'user_id'      => Auth::id(),
                'action'       => $action,
                'subject_type' => static::class,
                'subject_id'   => $this->getKey(),
                'description'  => $description ?? sprintf(
                    '%s %s #%s',
                    ucfirst($action),
                    class_basename($this),
                    $this->getKey()
                ),
                'properties'   => $action === 'updated'
                    ? ['changes' => $this->getChanges(), 'original' => array_intersect_key($this->getOriginal(), $this->getChanges())]
                    : null,
                'ip_address'   => request()->ip(),
            ]);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
