<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use LogicException;

/**
 * An append-only record of who viewed or changed clinical and payment data.
 */
class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'event', 'changes', 'ip_address'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Audit logs cannot be changed.'));
        static::deleting(fn () => throw new LogicException('Audit logs cannot be deleted.'));
    }

    protected function casts(): array
    {
        return [
            // Encrypted because changes include clinical notes.
            'changes' => 'encrypted:array',
        ];
    }

    /**
     * @param  array<string, array{old: mixed, new: mixed}>  $changes
     */
    public static function record(string $event, Model $subject, array $changes = []): void
    {
        $log = new self([
            'user_id' => auth()->id(),
            'event' => $event,
            'changes' => $changes ?: null,
            'ip_address' => app()->runningInConsole() ? null : request()->ip(),
        ]);

        $log->subject()->associate($subject)->save();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }
}
