<?php

namespace App\Observers;

use App\Models\Payment;
use App\Enums\PaymentStatus;
use App\Enums\AppointmentStatus;
use App\Services\AppointmentTransitionService;

class PaymentObserver
{
    /**
     * Handle the Payment "updated" event.
     */
    public function updated(Payment $payment): void
    {
        if ($payment->wasChanged('status') && $payment->status === PaymentStatus::PAID) {
            $appointment = $payment->appointment;
            // Never revive a cancelled appointment or reopen a finished one.
            if ($appointment?->status === AppointmentStatus::PENDING) {
                app(AppointmentTransitionService::class)->transition($appointment, AppointmentStatus::CONFIRMED);
            }
        }
    }
}
