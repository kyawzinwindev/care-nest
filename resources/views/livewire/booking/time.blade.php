@include('livewire.booking.heading', ['title' => 'Pick a date and time', 'back' => 'Doctors'])

@if ($errors->has('timeSlotId') || $errors->has('date'))
    <x-ui.alert type="error" class="mb-6">{{ $errors->first('timeSlotId') ?: $errors->first('date') }}</x-ui.alert>
@endif

@if ($this->availableDates->isEmpty())
    <p class="p-8 border border-slate-800 text-slate-400 text-sm text-center rounded-2xl">This doctor has no upcoming dates. Please go back and choose another doctor.</p>
@else
    <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
        <div>
            <h2 class="text-sm font-semibold text-slate-300 mb-3">Date</h2>
            <x-ui.date-picker :dates="$this->availableDates" :selected="$date" />
        </div>
        <div class="md:col-span-2 min-w-0">
            <h2 class="text-sm font-semibold text-slate-300 mb-3">Time{{ $date ? ' on '.Carbon\Carbon::parse($date)->format('l, M j') : '' }}</h2>
            <x-ui.slot-picker :slots="$this->timeSlots" :selected="$timeSlotId" action="selectTimeSlot(%d)" />
        </div>
    </div>

    <div class="mt-8 flex flex-col sm:flex-row sm:items-center sm:justify-end gap-4">
        <p class="text-sm text-slate-400">Your time is held only once you complete the booking.</p>
        <x-ui.button wire:click="goToStep(4)" :disabled="! $timeSlotId">Continue</x-ui.button>
    </div>
@endif
