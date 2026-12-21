{{-- Times for one day. Taken times stay visible so patients see the whole day. --}}
@props(['slots', 'selected' => null, 'action'])

<div role="group" aria-label="Time" class="grid grid-cols-2 sm:grid-cols-3 gap-3">
    @forelse ($slots as $slot)
        @php($free = $slot->status === \App\Enums\TimeSlotStatus::AVAILABLE)
        <button type="button" wire:key="slot-{{ $slot->id }}" wire:click="{!! sprintf($action, $slot->id) !!}" @disabled(! $free)
            aria-pressed="{{ $selected === $slot->id ? 'true' : 'false' }}"
            class="px-3 py-3.5 rounded-xl border text-sm font-semibold transition-colors {{ $selected === $slot->id ? 'border-cyan-400 bg-cyan-500/20 text-white' : ($free ? 'border-slate-700 bg-slate-950 text-slate-200 hover:border-cyan-500/60' : 'border-slate-800 text-slate-400 cursor-not-allowed') }}">
            <span class="{{ $free ? '' : 'line-through' }}">{{ $slot->time_range }}</span>
            @unless ($free)
                <span class="block text-xs font-normal mt-0.5">Not available</span>
            @endunless
            @if ($slot->schedule->branch)
                <span class="block text-xs font-normal text-slate-400 mt-0.5">{{ $slot->schedule->branch->name }}</span>
            @endif
        </button>
    @empty
        <p class="col-span-full p-8 border border-slate-800 text-slate-400 text-sm text-center rounded-2xl">No times left on this date. Please choose another.</p>
    @endforelse
</div>
