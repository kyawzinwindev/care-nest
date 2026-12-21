@props(['type' => 'success'])

<div role="{{ $type === 'error' ? 'alert' : 'status' }}" {{ $attributes->class([
    'p-4 border rounded-2xl text-sm font-medium',
    match ($type) {
        'error' => 'bg-rose-500/10 border-rose-500/30 text-rose-300',
        'warning' => 'bg-amber-500/10 border-amber-500/30 text-amber-300',
        'info' => 'bg-cyan-500/10 border-cyan-500/30 text-cyan-300',
        default => 'bg-emerald-500/10 border-emerald-500/30 text-emerald-300',
    },
]) }}>{{ $slot }}</div>
