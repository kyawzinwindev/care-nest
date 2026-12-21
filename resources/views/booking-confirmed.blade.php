@php
    [$title, $message, $icon, $color] = match ($appointment->status) {
        \App\Enums\AppointmentStatus::PENDING => ['Booking received', "Your time is reserved. You don't need to pay again.", 'heroicon-o-check-circle', 'text-emerald-600'],
        \App\Enums\AppointmentStatus::CONFIRMED => ['Booking confirmed', 'The clinic is expecting you.', 'heroicon-o-check-circle', 'text-emerald-600'],
        \App\Enums\AppointmentStatus::CANCELLED => ['Booking cancelled', 'This visit is not going ahead, and its time is no longer reserved.', 'heroicon-o-x-circle', 'text-rose-700'],
        \App\Enums\AppointmentStatus::FINISHED => ['Visit finished', 'Your medical record is in My appointments.', 'heroicon-o-check-circle', 'text-emerald-600'],
    };
@endphp

<x-layouts.app :title="$title">
    <div class="max-w-2xl mx-auto px-4 py-12">
        <div class="bg-white border border-slate-200 rounded-2xl p-6 sm:p-10">
            <div class="text-center">
                @svg($icon, 'w-16 h-16 mx-auto '.$color, ['aria-hidden' => 'true'])
                <h1 class="text-3xl font-extrabold text-slate-900 font-display mt-4">{{ $title }}</h1>
                <p class="text-slate-700 mt-2">{{ $message }}</p>
            </div>

            <dl class="mt-8 divide-y divide-slate-200 border-y border-slate-200 text-sm">
                @foreach (array_filter([
                    'Booking number' => '#'.$appointment->id,
                    'Treatment' => $appointment->service->name,
                    'Doctor' => $appointment->doctor->display_name,
                    'When' => $appointment->time_slot->schedule->date->format('l, M d, Y').', '.$appointment->time_slot->time_range,
                    'Where' => $appointment->time_slot->schedule->branch?->label,
                    'Amount' => 'THB '.number_format($appointment->payment->amount, 2),
                ]) as $label => $value)
                    <div class="flex justify-between gap-6 py-3">
                        <dt class="text-slate-600">{{ $label }}</dt>
                        <dd class="font-semibold text-slate-900 text-right">{{ $value }}</dd>
                    </div>
                @endforeach
                <div class="flex justify-between gap-6 py-3">
                    <dt class="text-slate-600">Status</dt>
                    <dd><x-ui.status-badge :status="$appointment->status" /></dd>
                </div>
            </dl>

            @if ($appointment->status === \App\Enums\AppointmentStatus::PENDING)
                <h2 class="font-bold text-slate-900 mt-8">What happens next</h2>
                <p class="text-sm text-slate-700 mt-2">The clinic checks your payment. When it is approved, the status changes to Confirmed and we email {{ auth()->user()->email }}.</p>
            @endif

            <div class="mt-8 flex flex-col sm:flex-row gap-3">
                <x-ui.button :href="route('appointments')" class="flex-1">View my appointments</x-ui.button>
                <x-ui.button :href="url('/')" variant="secondary" class="flex-1">Back to home</x-ui.button>
            </div>
        </div>
    </div>
</x-layouts.app>
