<?php

namespace App\Models;

use App\Enums\TimeSlotStatus;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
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
     * When the slot starts, in the clinic's timezone.
     */
    public function startsAt(): Carbon
    {
        return Carbon::parse(
            $this->schedule->date->format('Y-m-d').' '.$this->start_time,
            config('app.clinic_timezone'),
        );
    }

    public function isBookable(): bool
    {
        return $this->status === TimeSlotStatus::AVAILABLE && $this->startsAt()->isFuture();
    }

    public function appointment(): HasOne
    {
        return $this->hasOne(Appointment::class);
    }
}
