<div class="relative min-h-[85vh] py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-3xl mx-auto">
        <a href="{{ route('appointments') }}" class="text-xs font-semibold text-slate-500 hover:text-slate-300">&larr; Back to appointments</a>
        <h1 class="text-3xl font-extrabold text-white tracking-tight font-['Outfit'] mt-4">Reschedule Appointment</h1>
        <p class="text-sm text-slate-400 mt-1 mb-8">
            {{ $appointment->service->name }} with {{ $appointment->doctor->user->name }},
            currently {{ $appointment->time_slot->startsAt()->format('M d, Y \a\t H:i') }}
        </p>

        @if ($problem = $appointment->patientChangeProblem())
            <div class="p-6 rounded-2xl bg-amber-500/10 border border-amber-500/20 text-amber-400 text-sm">{{ $problem }}</div>
        @elseif ($this->dates->isEmpty())
            <div class="p-6 rounded-2xl border border-slate-800 bg-slate-950/60 text-slate-500 text-sm">This doctor has no upcoming dates. Please contact the clinic.</div>
        @else
            <div class="space-y-6">
                <div>
                    <label for="date" class="block text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2">Date</label>
                    <select id="date" wire:model.live="date" class="w-full px-4 py-3.5 rounded-xl bg-slate-900 border border-slate-800 text-slate-200">
                        @foreach ($this->dates as $option)
                            <option value="{{ $option }}">{{ $option->format('l, M d, Y') }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <span class="block text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2">Time</span>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        @forelse ($this->timeSlots as $slot)
                            <button type="button" wire:key="slot-{{ $slot->id }}" wire:click="$set('timeSlotId', {{ $slot->id }})" @disabled(! $slot->isBookable())
                                class="px-4 py-3 rounded-xl border text-sm font-semibold transition-all disabled:opacity-30 disabled:cursor-not-allowed {{ $timeSlotId === $slot->id ? 'border-cyan-400 bg-cyan-500/10 text-white' : 'border-slate-800 bg-slate-950/60 text-slate-300 hover:border-slate-700' }}">
                                {{ substr($slot->start_time, 0, 5) }}
                                @if ($slot->schedule->branch)
                                    <span class="block text-[10px] font-normal text-slate-500">{{ $slot->schedule->branch->name }}</span>
                                @endif
                            </button>
                        @empty
                            <p class="col-span-full text-sm text-slate-500">No times left on this date.</p>
                        @endforelse
                    </div>
                    @error('timeSlotId') <span class="text-xs text-rose-500 mt-2 block">{{ $message }}</span> @enderror
                </div>

                <button type="button" wire:click="save" wire:loading.attr="disabled" @disabled(! $timeSlotId)
                    class="px-6 py-3.5 text-sm font-bold rounded-xl text-slate-900 bg-gradient-to-r from-cyan-400 to-violet-500 disabled:opacity-30 disabled:cursor-not-allowed">
                    Confirm New Time
                </button>
            </div>
        @endif
    </div>
</div>
