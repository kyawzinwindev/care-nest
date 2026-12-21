<?php

namespace App\Models;

use App\Enums\AppointmentStatus;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Appointment extends Model
{
    use Auditable, SoftDeletes;

    protected $fillable = [
        'patient_id',
        'doctor_id',
        'service_id',
        'time_slot_id',
        'status',
        'prescription'
    ];

    protected function casts(): array
    {
        return [
            'status' => AppointmentStatus::class
        ];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function time_slot(): BelongsTo
    {
        return $this->belongsTo(TimeSlot::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    /**
     * Why the patient cannot cancel or reschedule this online, or null when they can.
     */
    public function patientChangeProblem(): ?string
    {
        $startsAt = $this->time_slot->startsAt();
        $notice = config('clinic.booking.cancellation_notice_hours');

        return match (true) {
            $startsAt->isPast() => 'This appointment has already started, so it can no longer be changed.',
            $this->status === AppointmentStatus::CONFIRMED && now()->addHours($notice)->isAfter($startsAt) => "Confirmed appointments need {$notice} hours' notice to change online. Please contact the clinic.",
            default => null,
        };
    }

    /**
     * Appointments still going ahead, or done, on today's date at the clinic.
     */
    public function scopeToday(Builder $query): void
    {
        $query->where($query->qualifyColumn('status'), '<>', AppointmentStatus::CANCELLED)
            ->whereHas('time_slot.schedule', fn (Builder $query) => $query
                ->whereDate('date', now(config('clinic.timezone'))->toDateString()));
    }
}
