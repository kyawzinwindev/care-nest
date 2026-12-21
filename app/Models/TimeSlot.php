<?php

namespace App\Models;

use App\Enums\TimeSlotStatus;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class TimeSlot extends Model
{
    protected $fillable = [
        'schedule_id',
        'start_time',
        'end_time',
        'status'
    ];

    protected function casts(): array
    {
        return [
            'status' => TimeSlotStatus::class
        ];
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(Schedule::class);
    }

    /**
     * The slot as people read it, such as "09:00 - 09:30".
     */
    protected function timeRange(): Attribute
    {
        return Attribute::get(fn () => substr($this->start_time, 0, 5).' - '.substr($this->end_time, 0, 5));
    }

    /**
     * When the slot starts, in the clinic's timezone.
     */
    public function startsAt(): Carbon
    {
        return Carbon::parse(
            $this->schedule->date->format('Y-m-d').' '.$this->start_time,
            config('clinic.timezone'),
        );
    }

    public function isBookable(): bool
    {
        return $this->status === TimeSlotStatus::AVAILABLE && $this->startsAt()->isFuture()
            && ! $this->schedule->isClosed();
    }

    /**
     * Every appointment made for this slot. All but one are cancelled.
     */
    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    public function appointment(): HasOne
    {
        return $this->hasOne(Appointment::class);
    }
}
