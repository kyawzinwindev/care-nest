<?php

namespace App\Observers;

use App\Models\Appointment;
use App\Enums\AppointmentStatus;
use App\Enums\PaymentStatus;
use App\Enums\TimeSlotStatus;
use App\Exceptions\InvalidAppointmentTransition;
use Illuminate\Support\Facades\DB;

class AppointmentObserver
{
    /**
     * Handle the Appointment "updating" event.
     */
    public function updating(Appointment $appointment): void
    {
        $isClosed = $appointment->getOriginal('status')->allowedTransitions() === [];

        if ($isClosed && $appointment->isDirty(['prescription', 'patient_id', 'doctor_id', 'service_id', 'time_slot_id'])) {
            throw new InvalidAppointmentTransition('A finished or cancelled appointment cannot be changed.');
        }

        if ($appointment->isDirty('status')) {
            $from = $appointment->getOriginal('status');

            if (! $from->canTransitionTo($appointment->status)) {
                throw InvalidAppointmentTransition::between($from, $appointment->status);
            }
        }

        if ($appointment->isDirty('status') && $appointment->status === AppointmentStatus::CONFIRMED) {
            $payment = $appointment->payment()->first();
            if (!$payment || $payment->status !== PaymentStatus::PAID) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'status' => 'Appointment cannot be confirmed because payment status is not Paid.',
                ]);
            }
        }
    }

    /**
     * Handle the Appointment "updated" event.
     */
    public function updated(Appointment $appointment): void
    {
        if ($appointment->wasChanged('status')) {
            if ($appointment->status === AppointmentStatus::CANCELLED) {
                DB::transaction(function () use ($appointment) {
                    $appointment->payment()
                        ->where('status', PaymentStatus::PAID)
                        ->first()
                        ?->update(['status' => PaymentStatus::REFUND_DUE]);

                    $timeSlot = $appointment->time_slot()->lockForUpdate()->first();
                    $isHeldByAnother = Appointment::where('time_slot_id', $appointment->time_slot_id)
                        ->whereKeyNot($appointment->getKey())
                        ->where('status', '<>', AppointmentStatus::CANCELLED)
                        ->exists();

                    if ($timeSlot && ! $isHeldByAnother) {
                        $timeSlot->update([
                            'status' => TimeSlotStatus::AVAILABLE,
                        ]);
                    }
                });
            } elseif ($appointment->status === AppointmentStatus::CONFIRMED) {
                DB::transaction(function () use ($appointment) {
                    $timeSlot = $appointment->time_slot()->lockForUpdate()->first();
                    if ($timeSlot) {
                        $timeSlot->update([
                            'status' => TimeSlotStatus::BOOKED,
                        ]);
                    }

                    $appointment->patient->user->notifications()->create([
                        'appointment_id' => $appointment->id,
                        'title' => 'Appointment Confirmed',
                        'message' => sprintf(
                            'Your appointment for %s with Dr. %s on %s is confirmed.',
                            $appointment->service->name,
                            $appointment->doctor->user->name,
                            \Carbon\Carbon::parse($appointment->time_slot->schedule->date)->format('M d, Y') . ' at ' . $appointment->time_slot->start_time
                        ),
                        'is_read' => false,
                    ]);

                    \Illuminate\Support\Facades\Mail::to($appointment->patient->user->email)
                        ->queue(new \App\Mail\AppointmentConfirmedMail($appointment));
                });
            }
        }
    }

    /**
     * Archive and restore the payment together with its appointment.
     */
    public function deleted(Appointment $appointment): void
    {
        $appointment->payment()->first()?->delete();
    }

    public function restored(Appointment $appointment): void
    {
        $appointment->payment()->onlyTrashed()->first()?->restore();
    }
}
