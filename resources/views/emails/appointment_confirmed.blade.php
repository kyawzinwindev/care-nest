@component('mail::message')
# Appointment Confirmed

Dear {{ $appointment->patient->display_name }},

We are pleased to inform you that your appointment at CareNest has been confirmed. Below are the appointment details:

- **Service / Treatment**: {{ $appointment->service->name }}
- **Consulting Doctor**: {{ $appointment->doctor->display_name }}
- **Date**: {{ \Carbon\Carbon::parse($appointment->time_slot->schedule->date)->format('M d, Y') }}
- **Time**: {{ $appointment->time_slot->time_range }}
@if ($appointment->time_slot->schedule->branch)
- **Branch**: {{ $appointment->time_slot->schedule->branch->label }}
@endif
- **Status**: Confirmed

To reschedule or cancel, open [My appointments]({{ route('appointments') }}) at least {{ config('clinic.booking.cancellation_notice_hours') }} hours before your visit.

Thanks,  
{{ config('app.name') }} Team
@endcomponent
