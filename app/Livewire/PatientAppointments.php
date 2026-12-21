<?php

namespace App\Livewire;

use App\Enums\AppointmentStatus;
use App\Enums\Role;
use App\Enums\TimeSlotStatus;
use App\Models\Appointment;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class PatientAppointments extends Component
{
    public ?int $cancellingId = null;

    public function mount()
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        if (Auth::user()->role !== Role::PATIENT) {
            return redirect('/');
        }
    }

    public function getAppointmentsProperty()
    {
        $patient = Auth::user()->patient;
        if (!$patient) {
            return collect();
        }

        return Appointment::where('patient_id', $patient->id)
            ->with(['doctor.user', 'service', 'payment', 'time_slot.schedule.branch'])
            ->orderBy('id', 'desc')
            ->get();
    }

    /**
     * Visits still to come, soonest first.
     */
    public function getUpcomingProperty()
    {
        return $this->appointments
            ->filter(fn (Appointment $appointment) => $this->isUpcoming($appointment))
            ->sortBy(fn (Appointment $appointment) => $appointment->time_slot->startsAt())
            ->values();
    }

    /**
     * Everything else, most recent first.
     */
    public function getPastProperty()
    {
        return $this->appointments
            ->reject(fn (Appointment $appointment) => $this->isUpcoming($appointment))
            ->sortByDesc(fn (Appointment $appointment) => $appointment->time_slot->startsAt())
            ->values();
    }

    private function isUpcoming(Appointment $appointment): bool
    {
        return in_array($appointment->status, [AppointmentStatus::PENDING, AppointmentStatus::CONFIRMED], true)
            && $appointment->time_slot->startsAt()->isFuture();
    }

    public function askToCancel(int $id): void
    {
        $this->cancellingId = $id;
    }

    /**
     * The appointment in the confirmation dialog. Only the patient's own can appear there.
     */
    public function getCancellingProperty(): ?Appointment
    {
        return $this->cancellingId ? $this->appointments->firstWhere('id', $this->cancellingId) : null;
    }

    public function cancelAppointment($id)
    {
        $this->cancellingId = null;
        $appointment = Appointment::findOrFail($id);

        try {
            $service = app(\App\Services\AppointmentCancellationService::class);
            $service->cancel($appointment);

            session()->flash('message', 'Appointment cancelled successfully.');

        } catch (\Illuminate\Auth\Access\AuthorizationException $e) {
            abort(403, $e->getMessage());
        } catch (\InvalidArgumentException $e) {
            session()->flash('error', $e->getMessage());
        } catch (\Exception $e) {
            report($e);
            session()->flash('error', 'Could not cancel appointment. Please try again.');
        }
    }

    public function render()
    {
        return view('livewire.patient-appointments')
            ->layout('components.layouts.app', ['title' => 'My appointments']);
    }
}
