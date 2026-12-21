<?php

namespace App\Services;

use App\Enums\AppointmentStatus;
use App\Enums\PaymentStatus;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PaymentRefundService
{
    /**
     * Record that money did arrive for an appointment cancelled before its payment was reviewed.
     */
    public function markDue(Payment $payment): void
    {
        $this->move($payment, PaymentStatus::PENDING, PaymentStatus::REFUND_DUE);
    }

    /**
     * Record that the clinic has sent the money back.
     */
    public function markRefunded(Payment $payment): void
    {
        $this->move($payment, PaymentStatus::REFUND_DUE, PaymentStatus::REFUNDED);
    }

    private function move(Payment $payment, PaymentStatus $from, PaymentStatus $to): void
    {
        DB::transaction(function () use ($payment, $from, $to) {
            $current = Payment::whereKey($payment->getKey())->lockForUpdate()->firstOrFail();

            if ($current->status !== $from || $current->appointment->status !== AppointmentStatus::CANCELLED) {
                throw new InvalidArgumentException('This payment is not waiting for that step. Please refresh the page.');
            }

            $current->update(['status' => $to]);
        });

        $payment->refresh();
    }
}
