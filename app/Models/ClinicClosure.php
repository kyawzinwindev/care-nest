<?php

namespace App\Models;

use App\Enums\AppointmentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Whole days when the clinic, or one doctor, takes no bookings.
 */
class ClinicClosure extends Model
{
    protected $fillable = ['doctor_id', 'starts_on', 'ends_on', 'reason'];

    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
        ];
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    /**
     * Appointments already booked on these days, which staff still need to move or cancel.
     *
     * @return Builder<Appointment>
     */
    public function affectedAppointments(): Builder
    {
        return Appointment::whereIn('status', [AppointmentStatus::PENDING, AppointmentStatus::CONFIRMED])
            ->when($this->doctor_id, fn (Builder $query) => $query->where('doctor_id', $this->doctor_id))
            ->whereHas('time_slot.schedule', fn (Builder $query) => $query
                ->whereDate('date', '>=', $this->starts_on)
                ->whereDate('date', '<=', $this->ends_on));
    }
}
