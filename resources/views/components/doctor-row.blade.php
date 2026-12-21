@props(['doctor', 'slotTime' => null])

<li>
    <a href="{{ route('booking', ['specialization' => $doctor->specialization->value]) }}" class="flex items-center gap-3 p-3 sm:gap-4 rounded-xl bg-white border border-slate-200 hover:border-blue-500 transition-colors focus-visible:outline-white">
        <span class="w-10 h-10 sm:w-11 sm:h-11 rounded-full bg-blue-100 text-blue-800 flex items-center justify-center font-bold text-sm shrink-0" aria-hidden="true">{{ $doctor->initials }}</span>
        <span class="min-w-0 flex-1">
            <span class="block font-semibold text-slate-900">{{ $doctor->display_name }}</span>
            <span class="block text-sm text-slate-600">{{ $doctor->specialization->label() }}</span>
        </span>
        @if ($slotTime)
            <span class="text-right text-sm shrink-0">
                <span class="block text-slate-600">{{ $slotTime->isSameDay(now(config('clinic.timezone'))) ? 'Today' : $slotTime->format('D, M j') }}</span>
                <span class="block font-bold text-teal-700">{{ $slotTime->format('H:i') }}</span>
            </span>
        @else
            @svg('heroicon-o-chevron-right', 'w-5 h-5 text-slate-500 shrink-0', ['aria-hidden' => 'true'])
        @endif
    </a>
</li>
