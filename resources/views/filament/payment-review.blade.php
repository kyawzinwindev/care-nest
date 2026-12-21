{{-- Styled inline because the panel does not load the patient site's stylesheet. --}}
@php($appointment = $payment->appointment)

<div style="display: grid; gap: 1rem;">
    @if ($warning ?? null)
        <p role="alert" style="padding: .75rem 1rem; border-radius: .5rem; background: #fef3c7; color: #78350f; font-size: .875rem; font-weight: 600; text-align: left;">{{ $warning }}</p>
    @endif

    <dl style="display: grid; grid-template-columns: auto 1fr; gap: .35rem 1rem; font-size: .875rem; text-align: left;">
        <dt style="opacity: .75;">Amount due</dt>
        <dd style="font-weight: 700; font-size: 1.25rem;">THB {{ number_format($payment->amount, 2) }}</dd>
        <dt style="opacity: .75;">Patient</dt>
        <dd>{{ $appointment?->patient->display_name }}</dd>
        <dt style="opacity: .75;">Visit</dt>
        <dd>{{ $appointment?->service->name }}, {{ $appointment?->time_slot->startsAt()->format('M d, Y H:i') }}</dd>
        <dt style="opacity: .75;">Method</dt>
        <dd>{{ $payment->method->label() }}</dd>
    </dl>

    @if ($url = $payment->receiptUrl())
        <a href="{{ $url }}" target="_blank" rel="noopener" style="display: block; text-align: center;">
            <img src="{{ $url }}" alt="Payment receipt" style="max-height: 24rem; max-width: 100%; margin: 0 auto; border-radius: .5rem;">
            <span style="display: inline-block; margin-top: .5rem; font-size: .8rem; text-decoration: underline;">Open full size in a new tab</span>
        </a>
    @else
        <p style="font-size: .875rem; font-weight: 600;">No receipt was uploaded for this payment.</p>
    @endif
</div>
