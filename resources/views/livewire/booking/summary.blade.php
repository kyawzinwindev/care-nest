<aside aria-label="Booking summary" class="bg-slate-50 border border-slate-200 rounded-2xl p-6 self-start">
    <h2 class="text-sm font-bold text-slate-900 mb-5">Your booking</h2>
    <dl class="space-y-4 text-sm">
        <div>
            <dt class="text-xs text-slate-600">Treatment</dt>
            <dd class="font-bold text-slate-900">{{ $this->selectedService?->name }}</dd>
        </div>
        <div>
            <dt class="text-xs text-slate-600">Doctor</dt>
            <dd class="font-bold text-slate-900">{{ $this->selectedDoctor?->display_name }}</dd>
        </div>
        @if ($slot = $this->selectedTimeSlot)
            <div>
                <dt class="text-xs text-slate-600">When</dt>
                <dd class="font-bold text-slate-900">{{ $slot->schedule->date->format('l, M d, Y') }}</dd>
                <dd class="text-blue-700">{{ $slot->time_range }}</dd>
                @if ($slot->schedule->branch)
                    <dd class="text-slate-700">{{ $slot->schedule->branch->label }}</dd>
                @endif
            </div>
        @endif
        <div class="pt-4 border-t border-slate-200 flex justify-between items-center text-base">
            <dt class="font-bold text-slate-900">Total</dt>
            <dd class="font-extrabold text-blue-700 font-display">THB {{ number_format($this->selectedService?->price ?? 0, 2) }}</dd>
        </div>
    </dl>
</aside>
