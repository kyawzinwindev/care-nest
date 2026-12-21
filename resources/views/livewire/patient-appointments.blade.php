<div class="py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-5xl mx-auto">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between mb-8 gap-4">
            <div>
                <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight font-display">My appointments</h1>
                <p class="text-sm text-slate-600 mt-1">Your upcoming visits and medical records</p>
            </div>
            <x-ui.button :href="route('booking')">Book another visit</x-ui.button>
        </div>

        @unless (auth()->user()->hasVerifiedEmail())
            <x-ui.alert type="warning" class="mb-6">
                Please <a href="{{ route('verification.notice') }}" class="underline underline-offset-4 font-bold">confirm your email</a> to download medical records.
            </x-ui.alert>
        @endunless

        @if (session()->has('message'))
            <x-ui.alert class="mb-6">{{ session('message') }}</x-ui.alert>
        @endif

        @if (session()->has('error'))
            <x-ui.alert type="error" class="mb-6">{{ session('error') }}</x-ui.alert>
        @endif

        @if ($this->appointments->isEmpty())
            <div class="p-12 border border-dashed border-slate-300 rounded-2xl text-center">
                @svg('heroicon-o-calendar-days', 'w-12 h-12 text-slate-600 mx-auto mb-4', ['aria-hidden' => 'true'])
                <h2 class="text-lg font-bold text-slate-900 mb-2">No appointments yet</h2>
                <p class="text-sm text-slate-600 max-w-sm mx-auto mb-6">Once you book a visit, its status and records appear here.</p>
                <x-ui.button :href="route('booking')">Book an appointment</x-ui.button>
            </div>
        @else
            <section aria-labelledby="upcoming" class="mb-12">
                <h2 id="upcoming" class="text-xl font-bold text-slate-900 font-display mb-4">Upcoming</h2>
                <ul class="space-y-4">
                    @forelse ($this->upcoming as $appointment)
                        @include('livewire.appointment-card')
                    @empty
                        <li class="p-6 border border-dashed border-slate-300 rounded-2xl text-sm text-slate-600">You have no upcoming visits.</li>
                    @endforelse
                </ul>
            </section>

            @if ($this->past->isNotEmpty())
                <section aria-labelledby="past">
                    <h2 id="past" class="text-xl font-bold text-slate-900 font-display mb-4">Past and cancelled</h2>
                    <ul class="space-y-4">
                        @foreach ($this->past as $appointment)
                            @include('livewire.appointment-card')
                        @endforeach
                    </ul>
                </section>
            @endif
        @endif
    </div>

    @if ($appointment = $this->cancelling)
        <div x-data x-trap.noscroll="true" @keydown.escape.window="$wire.set('cancellingId', null)" role="dialog" aria-modal="true" aria-labelledby="cancel-title" aria-describedby="cancel-text" class="fixed inset-0 z-[60] flex items-center justify-center p-4">
            <div wire:click="$set('cancellingId', null)" class="absolute inset-0 bg-slate-900/60" aria-hidden="true"></div>
            <div class="relative w-full max-w-md bg-white border border-slate-300 rounded-2xl p-6 sm:p-8 shadow-lg">
                <h2 id="cancel-title" class="text-xl font-bold text-slate-900 font-display">Cancel this visit?</h2>
                <div id="cancel-text" class="text-sm text-slate-700 mt-3 space-y-3">
                    <p>{{ $appointment->service->name }} with {{ $appointment->doctor->display_name }} on {{ $appointment->time_slot->startsAt()->format('M d, Y \a\t H:i') }}. This can't be undone.</p>
                    <p>
                        @if ($appointment->payment?->status === App\Enums\PaymentStatus::PAID)
                            Your THB {{ number_format($appointment->payment->amount, 2) }} will be marked for a full refund, and the clinic will contact you.
                        @else
                            If you already sent the money, the clinic will check it and arrange a refund.
                        @endif
                    </p>
                </div>
                <div class="mt-6 flex flex-col-reverse sm:flex-row gap-3">
                    <x-ui.button wire:click="$set('cancellingId', null)" variant="secondary" class="flex-1">Keep visit</x-ui.button>
                    <x-ui.button wire:click="cancelAppointment({{ $appointment->id }})" loading="cancelAppointment" loading-text="Cancelling..." variant="danger-solid" class="flex-1">Cancel visit</x-ui.button>
                </div>
            </div>
        </div>
    @endif
</div>
