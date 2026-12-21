<?php

namespace App\Services;

use App\Models\Appointment;
use App\Enums\AppointmentStatus;
use App\Enums\Role;
use App\Notifications\AppointmentCancelledNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class AppointmentCancellationService
{
    public function __construct(private AppointmentTransitionService $transitions)
    {
    }

    /**
     * Cancel an appointment.
     *
     * @param  \App\Models\Appointment  $appointment
     * @return void
     *
     * @throws \Illuminate\Auth\Access\AuthorizationException
     * @throws \InvalidArgumentException
     */
    public function cancel(Appointment $appointment): void
    {
        // 1. Authorization check
        if (Gate::denies('cancel', $appointment)) {
            throw new \Illuminate\Auth\Access\AuthorizationException('This action is unauthorized.');
        }

        if (auth()->user()?->role === Role::PATIENT && $problem = $appointment->patientCancellationProblem()) {
            throw new \InvalidArgumentException($problem);
        }

        $this->cancelAsSystem($appointment);
    }

    /**
     * Cancel without a signed-in user, for scheduled jobs.
     */
    public function cancelAsSystem(Appointment $appointment): void
    {
        // Cancel and notify together. The transition re-checks the state under a lock,
        // and AppointmentObserver releases the slot and records any refund due.
        DB::transaction(function () use ($appointment) {
            $this->transitions->transition($appointment, AppointmentStatus::CANCELLED);

            // Notify patient
            $patientUser = $appointment->patient?->user;
            if ($patientUser) {
                $patientUser->notify(new AppointmentCancelledNotification($appointment));
            }
        });
    }
}
