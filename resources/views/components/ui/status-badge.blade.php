@props(['status'])

<span {{ $attributes->class([
    'text-xs font-bold px-2.5 py-0.5 rounded-full border',
    match ($status->color()) {
        'success' => 'bg-emerald-500/10 text-emerald-300 border-emerald-500/30',
        'warning' => 'bg-amber-500/10 text-amber-300 border-amber-500/30',
        'info' => 'bg-cyan-500/10 text-cyan-300 border-cyan-500/30',
        default => 'bg-rose-500/10 text-rose-300 border-rose-500/30',
    },
]) }}>{{ $status->label() }}</span>
