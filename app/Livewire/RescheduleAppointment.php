<?php

namespace App\Livewire;

use App\Exceptions\BookingUnavailable;
use App\Models\Appointment;
use App\Services\AppointmentRescheduleService;
use App\Services\DoctorAvailability;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;

class RescheduleAppointment extends Component
{
    #[Locked]
    public Appointment $appointment;

    public ?string $date = null;

    public ?int $timeSlotId = null;

    public function mount(Appointment $appointment): void
    {
        Gate::authorize('reschedule', $appointment);

        $this->appointment = $appointment;
        // Open on a day with a free time, not on a day that is already full or over.
        $this->date = app(DoctorAvailability::class)->nextSlot($appointment->doctor_id)?->schedule->date->format('Y-m-d')
            ?? $this->dates->first()?->format('Y-m-d');
    }

    public function getDatesProperty()
    {
        return app(DoctorAvailability::class)->dates($this->appointment->doctor_id);
    }

    public function getTimeSlotsProperty()
    {
        return $this->date
            ? app(DoctorAvailability::class)->slots($this->appointment->doctor_id, $this->date)
            : collect();
    }

    public function updatedDate(): void
    {
        $this->timeSlotId = null;
    }

    public function save(AppointmentRescheduleService $service)
    {
        $this->validate(['timeSlotId' => 'required|integer']);

        try {
            $service->reschedule($this->appointment, $this->timeSlotId);
        } catch (BookingUnavailable $e) {
            $this->timeSlotId = null;
            $this->addError('timeSlotId', $e->getMessage());

            return;
        } catch (UniqueConstraintViolationException) {
            $this->timeSlotId = null;
            $this->addError('timeSlotId', 'This time slot is not available. Please choose another.');

            return;
        }

        session()->flash('message', 'Your appointment has been rescheduled.');

        return $this->redirectRoute('appointments');
    }

    public function render()
    {
        return view('livewire.reschedule-appointment')
            ->layout('components.layouts.app', ['title' => 'Reschedule appointment']);
    }
}
