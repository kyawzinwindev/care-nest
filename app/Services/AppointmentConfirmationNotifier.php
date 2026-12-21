<?php

namespace App\Services;

use App\Mail\AppointmentConfirmedMail;
use App\Models\Appointment;
use Illuminate\Support\Facades\Mail;

class AppointmentConfirmationNotifier
{
    public function notify(Appointment $appointment): void
    {
        $user = $appointment->patient->user;

        // Walk-in patients have no account to notify.
        if (! $user) {
            return;
        }

        $user->notifications()->create([
            'appointment_id' => $appointment->id,
            'title' => 'Appointment Confirmed',
            'message' => sprintf(
                'Your appointment for %s with Dr. %s on %s is confirmed.',
                $appointment->service->name,
                $appointment->doctor->user->name,
                $appointment->time_slot->startsAt()->format('M d, Y \a\t H:i'),
            ),
            'is_read' => false,
        ]);

        Mail::to($user->email)->queue(new AppointmentConfirmedMail($appointment));
    }
}
