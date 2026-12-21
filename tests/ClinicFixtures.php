<?php

namespace Tests;

use App\Enums\AppointmentStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\Role;
use App\Enums\Specialization;
use App\Enums\TimeSlotStatus;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Payment;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\TimeSlot;
use App\Models\User;
use App\Services\AppointmentCancellationService;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

trait ClinicFixtures
{
    protected Doctor $doctor;

    protected Service $service;

    protected function setUpClinic(): void
    {
        Mail::fake();
        Storage::fake('public');
        Storage::fake('local');
        config(['clinic.payment.promptpay_id' => '0801234567']);

        // 08:00 in Bangkok, before the clinic opens.
        $this->travelTo('2026-03-10 01:00:00');

        $this->service = $this->createService(1500);
        $this->doctor = $this->createDoctor($this->service);
    }

    protected function createStaff(Role $role): User
    {
        return User::factory()->create(['role' => $role]);
    }

    protected function createPatient(): User
    {
        $user = User::factory()->create(['role' => Role::PATIENT]);
        $user->patient()->create(['dob' => '1990-01-01', 'weight' => 70, 'height' => 170]);

        return $user;
    }

    protected function createDoctor(Service $service): Doctor
    {
        $doctor = User::factory()->create(['role' => Role::DOCTOR])
            ->doctor()->create(['specialization' => Specialization::CARDIOLOGY]);
        $doctor->services()->attach($service);

        return $doctor;
    }

    protected function createService(int $price): Service
    {
        return Service::create([
            'name' => "Consultation {$price}",
            'description' => 'Test service',
            'price' => $price,
            'specialization' => Specialization::CARDIOLOGY,
        ]);
    }

    /**
     * @return Collection<int, TimeSlot>
     */
    protected function createSlots(int $daysAhead = 1)
    {
        return Schedule::create([
            'doctor_id' => $this->doctor->id,
            'date' => now()->addDays($daysAhead)->format('Y-m-d'),
            'start_time' => '09:00:00',
            'end_time' => '11:00:00',
            'slot_duration_minutes' => 30,
        ])->time_slots()->orderBy('start_time')->get();
    }

    protected function createAppointment(
        TimeSlot $slot,
        AppointmentStatus $status = AppointmentStatus::PENDING,
    ): Appointment {
        $appointment = Appointment::create([
            'patient_id' => $this->createPatient()->patient->id,
            'doctor_id' => $this->doctor->id,
            'service_id' => $this->service->id,
            'time_slot_id' => $slot->id,
            'status' => $status,
        ]);

        if ($status !== AppointmentStatus::CANCELLED) {
            TimeSlot::whereKey($slot->id)->update(['status' => TimeSlotStatus::BOOKED]);
        }

        Payment::create([
            'appointment_id' => $appointment->id,
            'amount' => $this->service->price,
            'method' => PaymentMethod::QR,
            'status' => PaymentStatus::PENDING,
        ]);

        return $appointment;
    }

    /**
     * @return array{Appointment, Appointment, TimeSlot}
     */
    protected function cancelThenRebook(): array
    {
        $slot = $this->createSlots()->first();
        $cancelled = $this->createAppointment($slot);

        $this->actingAs($cancelled->patient->user);
        app(AppointmentCancellationService::class)->cancel($cancelled);

        return [$cancelled, $this->createAppointment($slot), $slot];
    }
}
