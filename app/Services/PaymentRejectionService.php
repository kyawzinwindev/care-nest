<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Payment;
use App\Enums\PaymentStatus;
use App\Enums\AppointmentStatus;
use App\Notifications\PaymentRejectedNotification;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PaymentRejectionService
{
    public function __construct(private AppointmentTransitionService $transitions)
    {
    }

    /**
     * Reject a pending payment, cancelling its appointment if that is still pending.
     *
     * An appointment that was already cancelled is left alone: its slot may since
     * have been booked by another patient.
     *
     * @throws InvalidArgumentException when the payment has already been reviewed
     */
    public function reject(Payment $payment): void
    {
        DB::transaction(function () use ($payment) {
            $current = Payment::whereKey($payment->getKey())->lockForUpdate()->firstOrFail();

            if ($current->status !== PaymentStatus::PENDING) {
                throw new InvalidArgumentException('This payment has already been reviewed.');
            }

            $appointment = Appointment::whereKey($current->appointment_id)->lockForUpdate()->first();

            if ($appointment?->status === AppointmentStatus::PENDING) {
                $this->transitions->transition($appointment, AppointmentStatus::CANCELLED);

                $appointment->patient?->user?->notify(new PaymentRejectedNotification($appointment));
            }

            $current->update(['status' => PaymentStatus::REJECTED]);
        });

        $payment->refresh();
    }
}
