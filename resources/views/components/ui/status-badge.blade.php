@props(['status'])

<span {{ $attributes->class([
    'text-xs font-bold px-2.5 py-0.5 rounded-full border',
    match ($status->color()) {
        'success' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
        'warning' => 'bg-amber-50 text-amber-800 border-amber-300',
        'info' => 'bg-navy-50 text-navy-700 border-navy-200',
        default => 'bg-rose-50 text-rose-700 border-rose-200',
    },
]) }}>{{ $status->label() }}</span>
