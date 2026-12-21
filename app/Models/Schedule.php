<?php

namespace App\Models;

use App\Enums\TimeSlotStatus;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use InvalidArgumentException;
use LogicException;
use Override;

class Schedule extends Model
{
    protected $fillable = [
        'doctor_id',
        'branch_id',
        'date',
        'start_time',
        'end_time',
        'slot_duration_minutes'
    ];

    #[Override]
    protected static function booted(): void
    {
        static::saving(function (self $schedule) {
            // A zero-minute slot would never reach the end of the schedule.
            if ($schedule->slot_duration_minutes < 1) {
                throw new InvalidArgumentException('Slots must last at least one minute.');
            }
        });

        static::created(function (self $schedule) {
            $schedule->generateTimeSlots();
        });

        static::updating(function (self $schedule) {
            if ($schedule->hasAppointments()) {
                throw new LogicException('A schedule with appointments cannot be changed.');
            }
        });

        static::updated(function (self $schedule) {
            if ($schedule->wasChanged(['start_time', 'end_time', 'slot_duration_minutes'])) {
                $schedule->time_slots()->delete();
                $schedule->generateTimeSlots();
            }
        });

        // Returning false cancels the deletion.
        static::deleting(function (self $schedule) {
            if ($schedule->hasAppointments()) {
                return false;
            }

            $schedule->time_slots()->delete();
        });
    }

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'slot_duration_minutes' => 'integer'
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    public function time_slots(): HasMany
    {
        return $this->hasMany(TimeSlot::class);
    }

    /**
     * Leave out schedules on a clinic holiday or during the doctor's leave.
     */
    public function scopeOpen(Builder $query): void
    {
        $query->whereNotExists(fn ($closures) => $closures
            ->from('clinic_closures')
            ->whereColumn('starts_on', '<=', 'schedules.date')
            ->whereColumn('ends_on', '>=', 'schedules.date')
            ->where(fn ($who) => $who
                ->whereNull('clinic_closures.doctor_id')
                ->orWhereColumn('clinic_closures.doctor_id', 'schedules.doctor_id')));
    }

    public function isClosed(): bool
    {
        return self::open()->whereKey($this->getKey())->doesntExist();
    }

    /**
     * Whether any appointment was ever made here, including cancelled and archived ones.
     */
    public function hasAppointments(): bool
    {
        return $this->time_slots()
            ->whereHas('appointments', fn ($query) => $query->withTrashed())
            ->exists();
    }

    /**
     * Why patients could never use this schedule, or null when it is fine to save.
     */
    public function problem(): ?string
    {
        $minutes = Carbon::parse($this->start_time)->diffInMinutes(Carbon::parse($this->end_time));

        return match (true) {
            $this->isDirty('date') && $this->date->format('Y-m-d') < now(config('clinic.timezone'))->format('Y-m-d') => 'This date has already passed. Please choose today or later.',
            $minutes < $this->slot_duration_minutes => 'Each visit is longer than these hours, so there would be no times to book.',
            $this->isDirty(['date', 'doctor_id']) && $this->fallsInClosure() => 'The clinic is closed or the doctor is on leave that day. Remove the holiday or leave first.',
            $this->overlapsAnother() => 'This doctor already has a schedule during these hours.',
            default => null,
        };
    }

    private function fallsInClosure(): bool
    {
        return ClinicClosure::whereDate('starts_on', '<=', $this->date)
            ->whereDate('ends_on', '>=', $this->date)
            ->where(fn (Builder $query) => $query->whereNull('doctor_id')->orWhere('doctor_id', $this->doctor_id))
            ->exists();
    }

    public function overlapsAnother(): bool
    {
        return self::where('doctor_id', $this->doctor_id)
            ->whereDate('date', $this->date)
            ->whereKeyNot($this->getKey() ?? 0)
            ->whereTime('start_time', '<', Carbon::parse($this->end_time)->format('H:i:s'))
            ->whereTime('end_time', '>', Carbon::parse($this->start_time)->format('H:i:s'))
            // A locking read sees schedules saved while this one was waiting.
            ->lockForUpdate()
            ->first(['id']) !== null;
    }

    public function generateTimeSlots(): void
    {
        $start = Carbon::parse($this->start_time);
        $end = Carbon::parse($this->end_time);
        $slots = [];

        while (($slotEnd = $start->copy()->addMinutes($this->slot_duration_minutes)) <= $end) {
            $slots[] = [
                'schedule_id' => $this->id,
                'start_time' => $start->format('H:i:s'),
                'end_time' => $slotEnd->format('H:i:s'),
                'status' => TimeSlotStatus::AVAILABLE->value,
                'created_at' => now(),
                'updated_at' => now(),
            ];

            $start = $slotEnd;
        }

        TimeSlot::insert($slots);
    }
}
