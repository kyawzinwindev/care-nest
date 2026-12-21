@props(['variant' => 'primary', 'size' => 'md', 'href' => null, 'type' => 'button', 'loading' => null, 'loadingText' => 'Please wait...'])

@php
    $classes = [
        'inline-flex items-center justify-center gap-2 rounded-xl text-center transition-colors disabled:opacity-40 disabled:cursor-not-allowed',
        match ($size) {
            'sm' => 'px-4 py-2.5 text-xs font-semibold',
            'lg' => 'px-8 py-4 text-base font-bold',
            default => 'px-6 py-3.5 text-sm font-bold',
        },
        match ($variant) {
            'secondary' => 'text-slate-200 bg-slate-900/60 border border-slate-700 hover:bg-slate-800 hover:text-white',
            'accent' => 'text-cyan-400 border border-cyan-500/30 hover:bg-cyan-500/10',
            'danger' => 'text-rose-400 border border-rose-500/30 hover:bg-rose-500/10',
            'danger-solid' => 'text-white bg-rose-700 hover:bg-rose-600',
            default => 'text-slate-900 bg-gradient-to-r from-cyan-400 to-violet-400 hover:from-cyan-300 hover:to-violet-300',
        },
    ];
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" @if ($loading) wire:loading.attr="disabled" wire:target="{{ $loading }}" @endif {{ $attributes->class($classes) }}>
        @if ($loading)
            <span wire:loading.remove wire:target="{{ $loading }}">{{ $slot }}</span>
            <span wire:loading.flex wire:target="{{ $loading }}" class="items-center gap-2">
                <x-ui.spinner /> {{ $loadingText }}
            </span>
        @else
            {{ $slot }}
        @endif
    </button>
@endif
