<?php

namespace Tests\Feature;

use App\Enums\AppointmentStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\Role;
use App\Enums\Specialization;
use App\Enums\TimeSlotStatus;
use App\Exceptions\InvalidAppointmentTransition;
use App\Filament\Resources\Appointments\Pages\EditAppointment;
use App\Filament\Resources\Payments\Pages\ListPayments;
use App\Livewire\BookingWizard\BookingWizard;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Payment;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\TimeSlot;
use App\Models\User;
use App\Notifications\AppointmentCancelledNotification;
use App\Services\AppointmentCancellationService;
use App\Services\PaymentApprovalService;
use App\Services\PaymentRejectionService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

class BookingIntegrityTest extends TestCase
{
    use RefreshDatabase;

    private Doctor $doctor;

    private Service $service;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        Storage::fake('public');

        // 08:00 in Bangkok, before the clinic opens.
        $this->travelTo('2026-03-10 01:00:00');

        $this->service = $this->createService(1500);
        $this->doctor = $this->createDoctor($this->service);
    }

    // --- Appointment state changes ---

    public function test_approving_a_cancelled_appointments_payment_does_not_double_book(): void
    {
        [$cancelled, $rebooked, $slot] = $this->cancelThenRebook();

        try {
            app(PaymentApprovalService::class)->approve($cancelled->payment);
            $this->fail('Approval should have been refused.');
        } catch (InvalidAppointmentTransition) {
        }

        $this->assertSame(PaymentStatus::PENDING, $cancelled->payment->fresh()->status);
        $this->assertSame(AppointmentStatus::CANCELLED, $cancelled->fresh()->status);
        $this->assertSame(AppointmentStatus::PENDING, $rebooked->fresh()->status);
        $this->assertSame(TimeSlotStatus::BOOKED, $slot->fresh()->status);
    }

    public function test_rejecting_a_cancelled_appointments_payment_keeps_the_new_booking(): void
    {
        [$cancelled, $rebooked, $slot] = $this->cancelThenRebook();

        app(PaymentRejectionService::class)->reject($cancelled->payment);

        $this->assertSame(PaymentStatus::REJECTED, $cancelled->payment->fresh()->status);
        $this->assertSame(AppointmentStatus::PENDING, $rebooked->fresh()->status);
        $this->assertSame(TimeSlotStatus::BOOKED, $slot->fresh()->status);
    }

    public function test_a_stale_second_cancel_does_not_release_the_new_booking(): void
    {
        $slot = $this->createSlots()->first();
        $appointment = $this->createAppointment($slot);
        $stale = Appointment::find($appointment->id);
        $this->actingAs($appointment->patient->user);

        app(AppointmentCancellationService::class)->cancel($appointment);
        $this->createAppointment($slot);

        try {
            app(AppointmentCancellationService::class)->cancel($stale);
            $this->fail('The second cancellation should have been refused.');
        } catch (InvalidAppointmentTransition) {
        }

        $this->assertSame(TimeSlotStatus::BOOKED, $slot->fresh()->status);
    }

    public function test_marking_a_payment_paid_never_reopens_a_closed_appointment(): void
    {
        foreach ([AppointmentStatus::CANCELLED, AppointmentStatus::FINISHED] as $index => $status) {
            $appointment = $this->createAppointment($this->createSlots($index + 1)->first(), $status);

            $appointment->payment->update(['status' => PaymentStatus::PAID]);

            $this->assertSame($status, $appointment->fresh()->status);
        }
    }

    public function test_only_allowed_status_changes_are_accepted(): void
    {
        $allowed = ['pending>confirmed', 'pending>cancelled', 'confirmed>finished', 'confirmed>cancelled'];

        foreach (AppointmentStatus::cases() as $from) {
            foreach (AppointmentStatus::cases() as $to) {
                $this->assertSame(
                    in_array("{$from->value}>{$to->value}", $allowed, true),
                    $from->canTransitionTo($to),
                    "{$from->value} to {$to->value}",
                );
            }
        }

        $appointment = $this->createAppointment($this->createSlots()->first(), AppointmentStatus::CANCELLED);
        $this->expectException(InvalidAppointmentTransition::class);
        $appointment->update(['status' => AppointmentStatus::PENDING]);
    }

    public function test_the_database_allows_one_active_appointment_per_slot(): void
    {
        $slot = $this->createSlots()->first();
        $this->createAppointment($slot, AppointmentStatus::CANCELLED);
        $this->createAppointment($slot, AppointmentStatus::CANCELLED);
        $this->createAppointment($slot);

        $this->expectException(UniqueConstraintViolationException::class);
        $this->createAppointment($slot);
    }

    public function test_payment_actions_in_the_admin_panel(): void
    {
        [$cancelled, $rebooked] = $this->cancelThenRebook();
        $this->actingAs(User::factory()->create(['role' => Role::ADMIN]));

        Livewire::test(ListPayments::class)
            ->assertTableActionHidden('approve', $cancelled->payment)
            ->assertTableActionVisible('reject', $cancelled->payment)
            ->callTableAction('approve', $rebooked->payment);

        $this->assertSame(PaymentStatus::PAID, $rebooked->payment->fresh()->status);
        $this->assertNotNull($rebooked->payment->fresh()->paid_at);
        $this->assertSame(AppointmentStatus::CONFIRMED, $rebooked->fresh()->status);
    }

    public function test_cancelling_from_the_edit_form_releases_the_slot_and_notifies_the_patient(): void
    {
        Notification::fake();
        $slot = $this->createSlots()->first();
        $appointment = $this->createAppointment($slot);
        $this->actingAs(User::factory()->create(['role' => Role::ADMIN]));

        Livewire::test(EditAppointment::class, ['record' => $appointment->id])
            ->fillForm(['status' => AppointmentStatus::CANCELLED->value])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(AppointmentStatus::CANCELLED, $appointment->fresh()->status);
        $this->assertSame(TimeSlotStatus::AVAILABLE, $slot->fresh()->status);
        Notification::assertSentTo($appointment->patient->user, AppointmentCancelledNotification::class);
    }

    public function test_a_doctor_can_finish_a_confirmed_appointment_but_nobody_can_reopen_it(): void
    {
        $appointment = $this->createAppointment($this->createSlots()->first(), AppointmentStatus::CONFIRMED);
        $this->actingAs($this->doctor->user);

        Livewire::test(EditAppointment::class, ['record' => $appointment->id])
            ->fillForm(['status' => AppointmentStatus::FINISHED->value, 'prescription' => 'Rest.'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(AppointmentStatus::FINISHED, $appointment->fresh()->status);
        $this->assertSame('Rest.', $appointment->fresh()->prescription);

        // The status field is disabled once finished, but a crafted request can still set it.
        Livewire::test(EditAppointment::class, ['record' => $appointment->id])
            ->set('data.status', AppointmentStatus::PENDING->value)
            ->call('save');

        $this->assertSame(AppointmentStatus::FINISHED, $appointment->fresh()->status);
    }

    // --- Booking wizard ---

    public function test_a_patient_can_book_through_the_wizard(): void
    {
        $slot = $this->createSlots()->first();

        $this->wizardAtPayment($slot)->call('submitBooking')->assertHasNoErrors()->assertRedirect('/');

        $appointment = Appointment::sole();
        $this->assertSame($slot->id, $appointment->time_slot_id);
        $this->assertSame($this->doctor->id, $appointment->doctor_id);
        $this->assertSame($this->service->id, $appointment->service_id);
        $this->assertEquals(1500, $appointment->payment->amount);
        $this->assertSame(TimeSlotStatus::BOOKED, $slot->fresh()->status);
    }

    public function test_a_service_the_doctor_does_not_offer_is_refused(): void
    {
        $cheap = $this->createService(1);

        $this->assertBookingRefused(
            $this->wizardAtPayment($this->createSlots()->first())->set('serviceId', $cheap->id)
        );
    }

    public function test_a_doctor_who_does_not_own_the_slot_is_refused(): void
    {
        $other = $this->createDoctor($this->service);

        $this->assertBookingRefused(
            $this->wizardAtPayment($this->createSlots()->first())->set('doctorId', $other->id)
        );
    }

    public function test_a_slot_that_has_started_is_neither_offered_nor_bookable(): void
    {
        $slots = $this->createSlots(0);
        $wizard = $this->wizardAtPayment($slots->first());

        // 09:15 in Bangkok, which is still 02:15 UTC.
        $this->travelTo('2026-03-10 02:15:00');

        $this->assertSame($slots[1]->id, $wizard->instance()->timeSlots->first()->id);
        $this->assertBookingRefused($wizard);
    }

    public function test_a_taken_slot_is_refused(): void
    {
        $slot = $this->createSlots()->first();
        $wizard = $this->wizardAtPayment($slot);
        $this->createAppointment($slot);

        $wizard->call('submitBooking')
            ->assertHasErrors('timeSlotId')
            ->assertSee('no longer available')
            ->assertSet('step', 3);

        $this->assertSame(1, Appointment::count());
    }

    public function test_only_doctors_offering_the_service_are_listed(): void
    {
        $this->createDoctor($this->createService(900));
        $this->actingAs($this->createPatient());

        $wizard = Livewire::test(BookingWizard::class)
            ->call('selectSpecialization', Specialization::CARDIOLOGY->value)
            ->call('selectService', $this->service->id);

        $this->assertSame([$this->doctor->id], $wizard->instance()->doctors->pluck('id')->all());
    }

    public function test_changing_the_date_clears_the_selected_slot(): void
    {
        $slot = $this->createSlots(1)->first();
        $nextDay = $this->createSlots(2)->first();

        $wizard = $this->wizardAtSlots()
            ->call('selectTimeSlot', $slot->id)
            ->assertSet('timeSlotId', $slot->id)
            ->set('date', (string) $nextDay->schedule->date)
            ->assertSet('timeSlotId', null)
            ->call('goToStep', 4)
            ->assertHasErrors('timeSlotId')
            ->assertSet('step', 3);

        $wizard->call('selectTimeSlot', $nextDay->id)
            ->call('goToStep', 4)
            ->assertSet('step', 4)
            ->assertSee('Mar 12, 2026');
    }

    // --- Helpers ---

    private function createPatient(): User
    {
        $user = User::factory()->create(['role' => Role::PATIENT]);
        $user->patient()->create(['dob' => '1990-01-01', 'weight' => 70, 'height' => 170]);

        return $user;
    }

    private function createDoctor(Service $service): Doctor
    {
        $doctor = User::factory()->create(['role' => Role::DOCTOR])
            ->doctor()->create(['specialization' => Specialization::CARDIOLOGY]);
        $doctor->services()->attach($service);

        return $doctor;
    }

    private function createService(int $price): Service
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
    private function createSlots(int $daysAhead = 1)
    {
        return Schedule::create([
            'doctor_id' => $this->doctor->id,
            'date' => now()->addDays($daysAhead)->format('Y-m-d'),
            'start_time' => '09:00:00',
            'end_time' => '11:00:00',
            'slot_duration_minutes' => 30,
        ])->time_slots()->orderBy('start_time')->get();
    }

    private function createAppointment(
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
    private function cancelThenRebook(): array
    {
        $slot = $this->createSlots()->first();
        $cancelled = $this->createAppointment($slot);

        $this->actingAs($cancelled->patient->user);
        app(AppointmentCancellationService::class)->cancel($cancelled);

        return [$cancelled, $this->createAppointment($slot), $slot];
    }

    private function wizardAtSlots(): Testable
    {
        $this->actingAs($this->createPatient());

        return Livewire::test(BookingWizard::class)
            ->call('selectSpecialization', Specialization::CARDIOLOGY->value)
            ->call('selectService', $this->service->id)
            ->call('selectDoctor', $this->doctor->id);
    }

    private function wizardAtPayment(TimeSlot $slot): Testable
    {
        return $this->wizardAtSlots()
            ->call('selectTimeSlot', $slot->id)
            ->call('goToStep', 4)
            ->call('goToStep', 5)
            ->assertHasNoErrors()
            ->set('screenshot', UploadedFile::fake()->image('receipt.png'));
    }

    private function assertBookingRefused(Testable $wizard): void
    {
        $wizard->call('submitBooking')->assertHasErrors('timeSlotId')->assertSet('step', 3);

        $this->assertSame(0, Appointment::count());
        $this->assertSame(0, Payment::count());
    }
}
