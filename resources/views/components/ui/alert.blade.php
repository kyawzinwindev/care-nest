@props(['type' => 'success'])

<div role="{{ $type === 'error' ? 'alert' : 'status' }}" {{ $attributes->class([
    'p-4 border rounded-2xl text-sm font-medium',
    match ($type) {
        'error' => 'bg-rose-50 border-rose-200 text-rose-700',
        'warning' => 'bg-amber-50 border-amber-300 text-amber-800',
        'info' => 'bg-navy-50 border-navy-200 text-navy-700',
        default => 'bg-emerald-50 border-emerald-200 text-emerald-800',
    },
]) }}>{{ $slot }}</div>
