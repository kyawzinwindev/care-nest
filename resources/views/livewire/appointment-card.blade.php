<li wire:key="appointment-{{ $appointment->id }}" class="bg-slate-900/40 border border-slate-800/80 rounded-2xl p-5 sm:p-6 grid grid-cols-1 md:grid-cols-[1fr_auto_auto] md:items-center gap-5">
    <div>
        <div class="flex flex-wrap items-center gap-2 mb-2">
            <x-ui.status-badge :status="$appointment->status" />
            <span class="text-xs text-slate-400">Booking #{{ $appointment->id }}</span>
        </div>
        <h3 class="text-lg font-bold text-white">{{ $appointment->service->name }}</h3>
        <p class="text-sm text-slate-300">{{ $appointment->doctor->display_name }}</p>
    </div>

    <div class="md:min-w-48 text-sm">
        <p class="font-bold text-white">{{ $appointment->time_slot->schedule->date->format('D, M d, Y') }}</p>
        <p class="text-cyan-300">{{ $appointment->time_slot->time_range }}</p>
        @if ($appointment->time_slot->schedule->branch)
            <p class="text-slate-300">{{ $appointment->time_slot->schedule->branch->label }}</p>
        @endif
    </div>

    <div class="flex flex-wrap gap-2 md:justify-end md:min-w-56">
        @if ($appointment->status === App\Enums\AppointmentStatus::FINISHED)
            <x-ui.button :href="route('appointments.medical-record', $appointment)" size="sm" variant="accent" class="flex-1 md:flex-none">
                @svg('heroicon-o-arrow-down-tray', 'w-4 h-4', ['aria-hidden' => 'true']) Medical record (PDF)
            </x-ui.button>
        @elseif ($appointment->status !== App\Enums\AppointmentStatus::CANCELLED)
            @if ($problem = $appointment->patientChangeProblem())
                <p class="text-xs text-slate-400 md:max-w-56">{{ $problem }}</p>
            @else
                <x-ui.button :href="route('appointments.reschedule', $appointment)" size="sm" variant="accent" class="flex-1 md:flex-none">Reschedule</x-ui.button>
                <x-ui.button wire:click="askToCancel({{ $appointment->id }})" size="sm" variant="danger" class="flex-1 md:flex-none">Cancel</x-ui.button>
            @endif
        @endif
    </div>
</li>
