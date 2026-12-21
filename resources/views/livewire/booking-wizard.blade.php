@php($steps = [1 => 'Treatment', 2 => 'Doctor', 3 => 'Date and time', 4 => 'Your details', 5 => 'Payment'])

<div class="py-10 sm:py-12 px-4 sm:px-6 lg:px-8"
    x-data
    x-on:wizard-step-changed.window="$nextTick(() => { window.scrollTo({ top: 0 }); document.getElementById('wizard-heading')?.focus({ preventScroll: true }) })">
    <div class="max-w-5xl mx-auto">
        <nav aria-label="Booking progress" class="mb-10">
            <p class="text-sm text-slate-700 mb-4 sm:hidden">Step {{ $step }} of 5: <strong class="text-slate-900">{{ $steps[$step] ?? '' }}</strong></p>
            <ol class="grid grid-cols-5 gap-2">
                @foreach ($steps as $number => $label)
                    <li @if ($number === $step) aria-current="step" @endif class="border-t-4 pt-3 {{ $number <= $step ? 'border-navy-700' : 'border-slate-200' }}">
                        @if ($number < $step)
                            <button type="button" wire:click="goToStep({{ $number }})" class="inline-flex items-center gap-2 py-1 rounded text-sm font-semibold text-navy-700 underline underline-offset-4 hover:text-navy-500">
                                @svg('heroicon-m-check-circle', 'w-5 h-5', ['aria-hidden' => 'true'])
                                <span class="sr-only sm:not-sr-only">{{ $label }}</span>
                                <span class="sr-only">(done, go back)</span>
                            </button>
                        @else
                            <span class="inline-flex items-center gap-2 py-1 text-sm {{ $number === $step ? 'font-bold text-slate-900' : 'text-slate-600' }}">
                                <span aria-hidden="true">{{ $number }}</span>
                                <span class="sr-only sm:not-sr-only">{{ $label }}</span>
                            </span>
                        @endif
                    </li>
                @endforeach
            </ol>
        </nav>

        <div wire:loading.delay.long.flex wire:target="selectSpecialization, selectService, selectDoctor, selectTimeSlot, goToStep, startOver, date, isLogin" style="display: none" role="status" class="fixed bottom-6 left-1/2 -translate-x-1/2 z-40 items-center gap-2 px-4 py-2.5 rounded-full bg-slate-900 text-sm text-white shadow-xl">
            <x-ui.spinner /> Loading...
        </div>

        <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-5 sm:p-10">
            @includeWhen($step === 1, 'livewire.booking.treatment')
            @includeWhen($step === 2, 'livewire.booking.doctor')
            @includeWhen($step === 3, 'livewire.booking.time')
            @includeWhen($step === 4, 'livewire.booking.details')
            @includeWhen($step === 5, 'livewire.booking.payment')
        </div>

        @if ($step > 1)
            <p class="mt-6 text-center"><button type="button" wire:click="startOver" class="py-2 text-sm text-slate-600 hover:text-navy-700 underline underline-offset-4">Start over</button></p>
        @endif
    </div>
</div>
