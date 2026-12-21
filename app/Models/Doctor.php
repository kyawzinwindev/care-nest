<?php

namespace App\Models;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Builder;
use App\Enums\Specialization;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Doctor extends Model
{
    protected $fillable = ['user_id', 'specialization'];

    protected function casts(): array
    {
        return [
            'specialization' => Specialization::class
        ];
    }

    /**
     * The name with exactly one title, whether or not staff typed "Dr." in the account name.
     */
    /**
     * Leave out people who no longer have the doctor role.
     */
    public function scopePracticing(Builder $query): void
    {
        $query->whereHas('user', fn (Builder $query) => $query->where('role', Role::DOCTOR));
    }

    protected function displayName(): Attribute
    {
        return Attribute::get(fn () => preg_match('/^dr\b/i', $this->user->name)
            ? $this->user->name
            : 'Dr. '.$this->user->name);
    }

    protected function initials(): Attribute
    {
        return Attribute::get(fn () => collect(preg_split('/\s+/', preg_replace('/^dr\.?\s+/i', '', $this->display_name)))
            ->take(2)
            ->map(fn (string $part) => mb_strtoupper(mb_substr($part, 0, 1)))
            ->implode(''));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function schedule(): HasMany
    {
        return $this->hasMany(Schedule::class);
    }

    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }
}

