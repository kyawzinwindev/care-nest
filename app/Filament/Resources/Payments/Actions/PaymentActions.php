<?php

namespace App\Filament\Resources\Payments\Actions;

use App\Enums\AppointmentStatus;
use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Services\PaymentApprovalService;
use App\Services\PaymentRefundService;
use App\Services\PaymentRejectionService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use InvalidArgumentException;

/**
 * The reviewed steps a payment can take, shared by the payments list and the payment page.
 */
class PaymentActions
{
    /**
     * @return array<int, Action>
     */
    public static function all(): array
    {
        return [
            self::step(
                name: 'approve',
                label: 'Approve',
                done: 'Payment approved and appointment confirmed',
                run: fn (Payment $payment) => app(PaymentApprovalService::class)->approve($payment),
                warning: fn (Payment $payment) => self::visitWarning($payment),
            )
                ->icon('heroicon-o-check')
                ->color('success')
                ->visible(fn (Payment $record) => $record->status === PaymentStatus::PENDING
                    && $record->appointment?->status === AppointmentStatus::PENDING)
                ->modalDescription('Check that the receipt shows this exact amount. Approving confirms the appointment and tells the patient.'),

            self::step(
                name: 'reject',
                label: 'Reject',
                done: 'Payment rejected and appointment cancelled',
                run: fn (Payment $payment) => app(PaymentRejectionService::class)->reject($payment),
            )
                ->icon('heroicon-o-x-mark')
                ->color('danger')
                ->visible(fn (Payment $record) => $record->status === PaymentStatus::PENDING)
                ->modalDescription('This also cancels the appointment, frees its time and tells the patient.'),

            self::step(
                name: 'refund_due',
                label: 'Money received, refund',
                done: 'Payment marked as refund due',
                run: fn (Payment $payment) => app(PaymentRefundService::class)->markDue($payment),
            )
                ->icon('heroicon-o-arrow-uturn-left')
                ->color('warning')
                ->visible(fn (Payment $record) => self::isCancelledWith($record, PaymentStatus::PENDING))
                ->modalDescription('Use this if the patient really paid before the appointment was cancelled.'),

            self::step(
                name: 'refunded',
                label: 'Mark refunded',
                done: 'Payment marked as refunded',
                run: fn (Payment $payment) => app(PaymentRefundService::class)->markRefunded($payment),
            )
                ->icon('heroicon-o-arrow-uturn-left')
                ->color('warning')
                ->visible(fn (Payment $record) => self::isCancelledWith($record, PaymentStatus::REFUND_DUE))
                ->modalDescription('Confirm only after the money has been sent back to the patient.'),
        ];
    }

    private static function isCancelledWith(Payment $payment, PaymentStatus $status): bool
    {
        return $payment->status === $status && $payment->appointment?->status === AppointmentStatus::CANCELLED;
    }

    /**
     * The money may still be right, so staff decide, but they should not confirm such a visit unknowingly.
     */
    private static function visitWarning(Payment $payment): ?string
    {
        $slot = $payment->appointment?->time_slot;

        return match (true) {
            ! $slot => null,
            $slot->startsAt()->isPast() => 'This visit time has already passed. If the patient was not seen, reject the payment or reschedule the visit.',
            $slot->schedule->isClosed() => 'The clinic is closed or the doctor is on leave that day. Reschedule this visit after approving.',
            default => null,
        };
    }

    private static function step(string $name, string $label, string $done, \Closure $run, ?\Closure $warning = null): Action
    {
        return Action::make($name)
            ->label($label)
            ->requiresConfirmation()
            ->modalWidth('lg')
            ->modalContent(fn (Payment $record) => view('filament.payment-review', [
                'payment' => $record,
                'warning' => $warning ? $warning($record) : null,
            ]))
            ->action(function (Payment $record) use ($run, $done) {
                try {
                    $run($record);
                } catch (InvalidArgumentException $e) {
                    Notification::make()->title('Payment not updated')->body($e->getMessage())->danger()->send();

                    return;
                }

                $record->refresh();
                Notification::make()->title($done)->success()->send();
            });
    }
}
