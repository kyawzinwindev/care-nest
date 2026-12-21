@component('mail::message')
# Appointment Rescheduled

Dear {{ $appointment->patient->display_name }},

Your appointment at CareNest has a new time:

- **Service / Treatment**: {{ $appointment->service->name }}
- **Consulting Doctor**: Dr. {{ $appointment->doctor->user->name }}
- **New time**: {{ $appointment->time_slot->startsAt()->format('M d, Y \a\t H:i') }}
- **Previous time**: {{ $previousTime }}
@if ($appointment->time_slot->schedule->branch)
- **Branch**: {{ $appointment->time_slot->schedule->branch->label }}
@endif
- **Status**: {{ $appointment->status->label() }}

If the new time does not suit you, please contact the clinic.

Thanks,  
{{ config('app.name') }} Team
@endcomponent
