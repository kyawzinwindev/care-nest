@component('mail::message')
# Appointment Cancelled

Dear {{ $appointment->patient->display_name }},

We are writing to confirm that your appointment at CareNest has been cancelled. Below are the details of the cancelled appointment:

- **Service / Treatment**: {{ $appointment->service->name }}
- **Consulting Doctor**: Dr. {{ $appointment->doctor->user->name }}
- **Date**: {{ \Carbon\Carbon::parse($appointment->time_slot->schedule->date)->format('M d, Y') }}
- **Time**: {{ $appointment->time_slot->start_time }} - {{ $appointment->time_slot->end_time }}
@if ($appointment->time_slot->schedule->branch)
- **Branch**: {{ $appointment->time_slot->schedule->branch->label }}
@endif
- **Status**: Cancelled

@if ($appointment->payment?->status === \App\Enums\PaymentStatus::REFUND_DUE)
**Refund Information**:
Your payment of THB {{ number_format($appointment->payment->amount, 2) }} is due for a full refund. The clinic will contact you to arrange it.
@elseif ($appointment->payment?->status === \App\Enums\PaymentStatus::PENDING)
**Refund Information**:
Your payment had not been verified yet. If you already sent the money, the clinic will check it and arrange a refund.
@endif

If you did not request this cancellation or have any questions, please contact our clinic support immediately.

Thanks,  
{{ config('app.name') }} Team
@endcomponent
