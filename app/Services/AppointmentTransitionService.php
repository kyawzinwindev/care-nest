<?php

namespace App\Services;

use App\Enums\AppointmentStatus;
use App\Exceptions\InvalidAppointmentTransition;
use App\Models\Appointment;
use Illuminate\Support\Facades\DB;

class AppointmentTransitionService
{
    /**
     * Move an appointment to a new status, judged against its current database state
     * rather than the possibly stale instance the caller is holding.
     *
     * @param  array<string, mixed>  $attributes  Other attributes to save with the status.
     *
     * @throws InvalidAppointmentTransition
     */
    public function transition(Appointment $appointment, AppointmentStatus $to, array $attributes = []): void
    {
        DB::transaction(function () use ($appointment, $to, $attributes) {
            $current = Appointment::whereKey($appointment->getKey())->lockForUpdate()->firstOrFail();

            if (! $current->status->canTransitionTo($to)) {
                throw InvalidAppointmentTransition::between($current->status, $to);
            }

            $current->update([...$attributes, 'status' => $to]);
        });

        $appointment->refresh();
    }
}
