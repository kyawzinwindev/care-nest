<?php

namespace App\Services;

use App\Enums\AppointmentStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\InvalidAppointmentTransition;
use App\Models\Appointment;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PaymentApprovalService
{
    /**
     * Mark a pending payment as paid and confirm its appointment.
     *
     * @throws InvalidArgumentException when the payment or appointment is no longer pending
     */
    public function approve(Payment $payment): void
    {
        DB::transaction(function () use ($payment) {
            $current = Payment::whereKey($payment->getKey())->lockForUpdate()->firstOrFail();

            if ($current->status !== PaymentStatus::PENDING) {
                throw new InvalidArgumentException('This payment has already been reviewed.');
            }

            $appointment = Appointment::whereKey($current->appointment_id)->lockForUpdate()->firstOrFail();

            if ($appointment->status !== AppointmentStatus::PENDING) {
                throw InvalidAppointmentTransition::between($appointment->status, AppointmentStatus::CONFIRMED);
            }

            // PaymentObserver confirms the appointment when the payment becomes paid.
            $current->update([
                'status' => PaymentStatus::PAID,
                'paid_at' => now(),
            ]);
        });

        $payment->refresh();
    }
}
