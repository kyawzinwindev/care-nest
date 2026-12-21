<?php

namespace App\Services;

use App\Enums\AppointmentStatus;
use App\Enums\Role;
use App\Enums\TimeSlotStatus;
use App\Exceptions\BookingUnavailable;
use App\Models\Appointment;
use App\Models\TimeSlot;
use App\Notifications\AppointmentRescheduledNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class AppointmentRescheduleService
{
    /**
     * Move an open appointment to another slot of the same doctor.
     * Its status and payment stay as they are.
     *
     * @throws BookingUnavailable
     */
    public function reschedule(Appointment $appointment, int $newSlotId): void
    {
        Gate::authorize('reschedule', $appointment);

        DB::transaction(function () use ($appointment, $newSlotId) {
            $current = Appointment::whereKey($appointment->getKey())->lockForUpdate()->firstOrFail();

            if (! in_array($current->status, AppointmentStatus::open(), true)) {
                throw new BookingUnavailable('A finished or cancelled appointment cannot be rescheduled.');
            }

            if (auth()->user()->role === Role::PATIENT && $problem = $current->patientChangeProblem()) {
                throw new BookingUnavailable($problem);
            }

            // Locking in a fixed order keeps two patients swapping slots from deadlocking.
            $slots = TimeSlot::whereKey([$current->time_slot_id, $newSlotId])
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');
            $newSlot = $slots->get($newSlotId);

            if (! $newSlot?->isBookable() || $newSlot->schedule->doctor_id !== $current->doctor_id) {
                throw new BookingUnavailable('This time slot is not available. Please choose another.');
            }

            if (auth()->user()->role === Role::PATIENT && $current->patient->isBusyDuring($newSlot, except: $current)) {
                throw new BookingUnavailable('You already have another visit at this time. Please choose another time.');
            }

            $oldSlot = $slots->get($current->time_slot_id);
            $previousTime = $oldSlot->startsAt()->format('M d, Y \a\t H:i');

            $current->update(['time_slot_id' => $newSlot->id]);
            $oldSlot->update(['status' => TimeSlotStatus::AVAILABLE]);
            $newSlot->update(['status' => TimeSlotStatus::BOOKED]);

            $current->patient->user?->notify(
                new AppointmentRescheduledNotification($current->fresh(), $previousTime)
            );
        });

        $appointment->refresh();
    }
}
