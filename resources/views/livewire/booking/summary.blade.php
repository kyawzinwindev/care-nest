<aside aria-label="Booking summary" class="bg-slate-950/80 border border-slate-800 rounded-3xl p-6 self-start">
    <h2 class="text-sm font-bold text-white mb-5">Your booking</h2>
    <dl class="space-y-4 text-sm">
        <div>
            <dt class="text-xs text-slate-400">Treatment</dt>
            <dd class="font-bold text-white">{{ $this->selectedService?->name }}</dd>
        </div>
        <div>
            <dt class="text-xs text-slate-400">Doctor</dt>
            <dd class="font-bold text-white">{{ $this->selectedDoctor?->display_name }}</dd>
        </div>
        @if ($slot = $this->selectedTimeSlot)
            <div>
                <dt class="text-xs text-slate-400">When</dt>
                <dd class="font-bold text-white">{{ $slot->schedule->date->format('l, M d, Y') }}</dd>
                <dd class="text-cyan-300">{{ $slot->time_range }}</dd>
                @if ($slot->schedule->branch)
                    <dd class="text-slate-300">{{ $slot->schedule->branch->label }}</dd>
                @endif
            </div>
        @endif
        <div class="pt-4 border-t border-slate-800 flex justify-between items-center text-base">
            <dt class="font-bold text-white">Total</dt>
            <dd class="font-extrabold text-cyan-300 font-display">THB {{ number_format($this->selectedService?->price ?? 0, 2) }}</dd>
        </div>
    </dl>
</aside>
