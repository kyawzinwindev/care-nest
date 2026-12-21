@props(['dates', 'selected' => null])

<div role="group" aria-label="Date" class="flex md:flex-col gap-2 overflow-x-auto md:overflow-x-visible md:overflow-y-auto md:max-h-96 p-1 -m-1">
    @foreach ($dates as $date)
        @php($value = $date->format('Y-m-d'))
        <button type="button" wire:key="date-{{ $value }}" wire:click="$set('date', '{{ $value }}')"
            aria-pressed="{{ $selected === $value ? 'true' : 'false' }}"
            class="shrink-0 text-left px-4 py-3 rounded-xl border text-sm transition-colors {{ $selected === $value ? 'border-cyan-400 bg-cyan-500/20 text-white' : 'border-slate-700 bg-slate-950 text-slate-300 hover:border-slate-500 hover:text-white' }}">
            <span class="block md:inline text-xs md:text-sm">{{ $date->format('l') }}</span>
            <span class="font-semibold whitespace-nowrap">{{ $date->format('M j, Y') }}</span>
        </button>
    @endforeach
</div>
