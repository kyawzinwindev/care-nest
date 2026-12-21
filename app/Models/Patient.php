<?php

namespace App\Models;

use App\Enums\AppointmentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Patient extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'phone',
        'weight',
        'height',
        'dob'
    ];

    protected function casts(): array
    {
        return [
            'weight' => 'decimal:2',
            'height' => 'decimal:2',
            'dob' => 'date'
        ];
    }

    /**
     * Believable personal details, the same wherever they are entered.
     *
     * @return array<string, array<int, string>>
     */
    public static function detailRules(): array
    {
        return [
            'dob' => ['required', 'date', 'after:1900-01-01', 'before:today'],
            'weight' => ['required', 'numeric', 'min:1', 'max:500'],
            'height' => ['required', 'numeric', 'min:1', 'max:300'],
        ];
    }

    /**
     * Whether the patient already has another visit that overlaps this time.
     */
    public function isBusyDuring(TimeSlot $slot, ?Appointment $except = null): bool
    {
        return $this->appointment()
            ->whereIn('status', AppointmentStatus::open())
            ->when($except, fn (Builder $query) => $query->whereKeyNot($except->getKey()))
            ->whereHas('time_slot', fn (Builder $query) => $query
                ->where('start_time', '<', $slot->end_time)
                ->where('end_time', '>', $slot->start_time)
                ->whereHas('schedule', fn (Builder $query) => $query->whereDate('date', $slot->schedule->date)))
            ->exists();
    }

    public function hasReachedPendingLimit(): bool
    {
        return $this->appointment()->where('status', AppointmentStatus::PENDING)->count()
            >= config('clinic.booking.max_pending_per_patient');
    }

    /**
     * The account name, or the name staff recorded for a walk-in without an account.
     */
    protected function displayName(): Attribute
    {
        return Attribute::get(fn () => $this->user?->name ?? $this->name ?? 'Unknown patient');
    }

    /**
     * Match a name, phone number or email, with or without an account.
     */
    public function scopeMatching(Builder $query, string $search): void
    {
        $query->where(fn (Builder $query) => $query
            ->where('name', 'like', "%{$search}%")
            ->orWhere('phone', 'like', "%{$search}%")
            ->orWhereHas('user', fn (Builder $query) => $query
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function appointment(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }
}
