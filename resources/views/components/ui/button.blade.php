@props(['variant' => 'primary', 'size' => 'md', 'href' => null, 'type' => 'button', 'loading' => null, 'loadingText' => 'Please wait...'])

@php
    $classes = [
        'inline-flex items-center justify-center gap-2 rounded-xl text-center transition-colors disabled:opacity-40 disabled:cursor-not-allowed',
        match ($size) {
            'sm' => 'px-4 py-2.5 text-xs font-semibold',
            'lg' => 'px-8 py-4 text-base font-bold',
            'light' => 'text-navy-700 bg-white hover:bg-navy-100 focus-visible:outline-white',
            'light-outline' => 'text-white border border-navy-300 hover:bg-navy-600 focus-visible:outline-white',
            default => 'px-6 py-3.5 text-sm font-bold',
        },
        match ($variant) {
            'secondary' => 'text-slate-800 bg-white border border-slate-300 hover:bg-slate-100 hover:text-navy-700',
            'accent' => 'text-navy-700 border border-navy-300 bg-white hover:bg-navy-50',
            'danger' => 'text-rose-700 border border-rose-300 bg-white hover:bg-rose-50',
            'danger-solid' => 'text-white bg-rose-700 hover:bg-rose-800',
            'light' => 'text-navy-700 bg-white hover:bg-navy-100 focus-visible:outline-white',
            'light-outline' => 'text-white border border-navy-300 hover:bg-navy-600 focus-visible:outline-white',
            default => 'text-white bg-navy-700 hover:bg-navy-600',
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
