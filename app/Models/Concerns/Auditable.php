<?php

namespace App\Models\Concerns;

use App\Models\AuditLog;

trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(fn (self $model) => AuditLog::record('created', $model));
        static::deleted(fn (self $model) => AuditLog::record('deleted', $model));

        static::updated(function (self $model) {
            $changes = collect($model->getChanges())
                ->except('updated_at')
                ->map(fn ($new, string $key) => ['old' => $model->getRawOriginal($key), 'new' => $new])
                ->all();

            if ($changes) {
                AuditLog::record('updated', $model, $changes);
            }
        });
    }
}
