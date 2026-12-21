@include('livewire.booking.heading', ['title' => 'Choose your doctor', 'back' => 'Treatments'])

<x-ui.error name="doctorId" />

<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
    @forelse ($this->doctors as $doctor)
        @php($next = $this->nextSlots[$doctor->id] ?? null)
        <button type="button" wire:key="doctor-{{ $doctor->id }}" wire:click="selectDoctor({{ $doctor->id }})" wire:loading.attr="disabled" @disabled(! $next)
            class="w-full text-left p-5 sm:p-6 rounded-2xl border bg-slate-950/60 transition-colors flex items-center gap-4 enabled:hover:border-cyan-500/60 disabled:cursor-not-allowed {{ $doctorId === $doctor->id ? 'border-cyan-400' : 'border-slate-700' }}">
            <span class="w-14 h-14 rounded-2xl bg-gradient-to-tr from-cyan-400 to-violet-500 flex items-center justify-center text-slate-900 font-black text-lg shrink-0" aria-hidden="true">{{ $doctor->initials }}</span>
            <span class="min-w-0">
                <span class="block text-lg font-bold text-white">{{ $doctor->display_name }}</span>
                <span class="block text-sm text-slate-400">{{ $doctor->specialization->label() }}</span>
                @if ($next)
                    <span class="block text-sm text-emerald-300 mt-2">Next free: {{ $next->startsAt()->format('D, M j \a\t H:i') }}</span>
                @else
                    <span class="block text-sm text-amber-300 mt-2">No free times right now</span>
                @endif
            </span>
        </button>
    @empty
        <p class="sm:col-span-2 p-8 border border-slate-800 text-slate-400 text-sm text-center rounded-2xl">No doctor offers this treatment at the moment. Please choose another treatment.</p>
    @endforelse
</div>
