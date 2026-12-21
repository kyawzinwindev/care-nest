<div class="py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-4xl mx-auto">
        <a href="{{ route('appointments') }}" class="inline-block py-2 text-sm font-semibold text-slate-700 hover:text-navy-700"><span aria-hidden="true">&larr;</span> My appointments</a>
        <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight font-display mt-3">Reschedule Appointment</h1>
        <p class="text-slate-700 mt-2 mb-8">
            {{ $appointment->service->name }} with {{ $appointment->doctor->display_name }}.
            Currently <strong class="text-slate-900">{{ $appointment->time_slot->startsAt()->format('l, M d, Y \a\t H:i') }}</strong>.
        </p>

        @if ($problem = $appointment->patientChangeProblem())
            <x-ui.alert type="warning">{{ $problem }}</x-ui.alert>
        @elseif ($this->dates->isEmpty())
            <x-ui.alert type="warning">This doctor has no upcoming dates. Please contact the clinic.</x-ui.alert>
        @else
            @error('timeSlotId')
                <x-ui.alert type="error" class="mb-6">{{ $message }}</x-ui.alert>
            @enderror

            <div class="bg-white border border-slate-200 rounded-2xl p-5 sm:p-8 grid grid-cols-1 md:grid-cols-3 gap-8">
                <div>
                    <h2 class="text-sm font-semibold text-slate-700 mb-3">New date</h2>
                    <x-ui.date-picker :dates="$this->dates" :selected="$date" />
                </div>
                <div class="md:col-span-2 min-w-0">
                    <h2 class="text-sm font-semibold text-slate-700 mb-3">New time</h2>
                    <x-ui.slot-picker :slots="$this->timeSlots" :selected="$timeSlotId" action="$set('timeSlotId', %d)" />
                </div>
            </div>

            <div class="mt-6 flex justify-end">
                <x-ui.button wire:click="save" loading="save" loading-text="Saving..." :disabled="! $timeSlotId" class="w-full sm:w-auto">Confirm new time</x-ui.button>
            </div>
        @endif
    </div>
</div>
