<?php

namespace App\Models;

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
