{{-- Times for one day. Taken times stay visible so patients see the whole day. --}}
@props(['slots', 'selected' => null, 'action'])

<div role="group" aria-label="Time" class="grid grid-cols-2 sm:grid-cols-3 gap-3">
    @forelse ($slots as $slot)
        @php($free = $slot->status === \App\Enums\TimeSlotStatus::AVAILABLE)
        <button type="button" wire:key="slot-{{ $slot->id }}" wire:click="{!! sprintf($action, $slot->id) !!}" @disabled(! $free)
            aria-pressed="{{ $selected === $slot->id ? 'true' : 'false' }}"
            class="px-3 py-3.5 rounded-xl border text-sm font-semibold transition-colors {{ $selected === $slot->id ? 'border-navy-700 bg-navy-700 text-white' : ($free ? 'border-slate-300 bg-white text-slate-800 hover:border-navy-500' : 'border-slate-200 bg-slate-100 text-slate-600 cursor-not-allowed') }}">
            <span class="{{ $free ? '' : 'line-through' }}">{{ $slot->time_range }}</span>
            @unless ($free)
                <span class="block text-xs font-normal mt-0.5">Not available</span>
            @endunless
            @if ($slot->schedule->branch)
                <span class="block text-xs font-normal mt-0.5">{{ $slot->schedule->branch->name }}</span>
            @endif
        </button>
    @empty
        <p class="col-span-full p-8 border border-slate-200 text-slate-600 text-sm text-center rounded-2xl">No times left on this date. Please choose another.</p>
    @endforelse
</div>
