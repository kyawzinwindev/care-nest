<?php

namespace Tests\Feature;

use App\Enums\AppointmentStatus;
use App\Enums\Role;
use App\Enums\TimeSlotStatus;
use App\Filament\Resources\Appointments\Pages\ListAppointments;
use App\Filament\Resources\ClinicClosures\Pages\ManageClinicClosures;
use App\Livewire\BookingWizard\BookingWizard;
use App\Livewire\RescheduleAppointment;
use App\Models\Appointment;
use App\Models\ClinicClosure;
use App\Models\TimeSlot;
use App\Notifications\AppointmentRescheduledNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Tests\ClinicFixtures;
use Tests\TestCase;

class RescheduleTest extends TestCase
{
    use ClinicFixtures;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpClinic();
    }

    public function test_a_patient_can_move_an_appointment(): void
    {
        $old = $this->createSlots(3)->first();
        $new = $this->createSlots(4)->last();
        $appointment = $this->createAppointment($old, AppointmentStatus::CONFIRMED);
        $user = $appointment->patient->user;

        $this->actingAs($user)->get("/appointments/{$appointment->id}/reschedule")->assertOk()->assertSee('Mar 14, 2026');
        Livewire::test(RescheduleAppointment::class, ['appointment' => $appointment])
            ->set('date', '2026-03-14')
            ->assertSeeHtml("\$set('timeSlotId', {$new->id})")
            ->assertDontSee('No times left on this date');
        $this->move($appointment, $new)->assertHasNoErrors()->assertRedirect('/appointments');

        $this->assertSame($new->id, $appointment->fresh()->time_slot_id);
        $this->assertSame(AppointmentStatus::CONFIRMED, $appointment->fresh()->status);
        $this->assertSame(TimeSlotStatus::AVAILABLE, $old->fresh()->status);
        $this->assertSame(TimeSlotStatus::BOOKED, $new->fresh()->status);
        $this->assertStringContainsString(
            'from Mar 13, 2026 at 09:00 to Mar 14, 2026 at 10:30',
            $user->notifications()->sole()->message,
        );
        $email = (new AppointmentRescheduledNotification($appointment->fresh(), 'before'))->toMail($user)->render();
        $this->assertStringContainsString('Mar 14, 2026 at 10:30', (string) $email);
    }

    public function test_unsuitable_slots_are_refused(): void
    {
        $slots = $this->createSlots(3);
        $appointment = $this->createAppointment($slots[0]);
        $this->createAppointment($slots[1]);
        $past = $this->createSlots(-1)->first();
        $mine = $this->doctor;
        $this->doctor = $this->createDoctor($this->service);
        $otherDoctors = $this->createSlots(3)->first();
        $this->doctor = $mine;
        $this->actingAs($appointment->patient->user);

        foreach ([$slots[0], $slots[1], $past, $otherDoctors] as $slot) {
            $this->move($appointment, $slot)->assertHasErrors('timeSlotId');
        }

        $this->assertSame($slots[0]->id, $appointment->fresh()->time_slot_id);
        $this->assertSame(TimeSlotStatus::BOOKED, $slots[0]->fresh()->status);
    }

    public function test_patients_cannot_move_other_patients_late_or_closed_appointments(): void
    {
        $free = $this->createSlots(5)->first();
        $today = $this->createSlots(0);
        $late = $this->createAppointment($today[2], AppointmentStatus::CONFIRMED);
        $cancelled = $this->createAppointment($today[3], AppointmentStatus::CANCELLED);

        $this->actingAs($this->createPatient())->get("/appointments/{$late->id}/reschedule")->assertForbidden();

        $this->actingAs($late->patient->user);
        $this->move($late, $free)->assertHasErrors('timeSlotId');
        $this->actingAs($cancelled->patient->user);
        $this->move($cancelled, $free)->assertHasErrors('timeSlotId');

        // Staff are not bound by the notice period.
        Livewire::actingAs($this->createStaff(Role::ADMIN))->test(ListAppointments::class)
            ->assertTableActionHidden('reschedule', $cancelled)
            ->callTableAction('reschedule', $late, ['date' => '2026-03-15', 'time_slot_id' => $free->id])
            ->assertHasNoTableActionErrors();
        $this->assertSame($free->id, $late->fresh()->time_slot_id);
    }

    public function test_holidays_and_leave_close_bookings(): void
    {
        $slot = $this->createSlots(1)->first();
        $this->createSlots(2);
        $booked = $this->createAppointment(TimeSlot::where('schedule_id', $slot->schedule_id)->get()->last());
        $colleague = $this->createDoctor($this->service);
        $dates = fn () => $this->wizard()->instance()->availableDates->map->format('Y-m-d')->all();
        $this->actingAs($this->createPatient());
        $this->assertSame(['2026-03-11', '2026-03-12'], $dates());

        $closure = ClinicClosure::create(['doctor_id' => $colleague->id, 'starts_on' => '2026-03-11', 'ends_on' => '2026-03-11']);
        $this->assertSame(['2026-03-11', '2026-03-12'], $dates());
        $this->assertSame(0, $closure->affectedAppointments()->count());

        foreach ([$this->doctor->id, null] as $doctorId) {
            $closure->update(['doctor_id' => $doctorId]);
            $this->assertSame(['2026-03-12'], $dates());
            $this->assertSame([$booked->id], $closure->affectedAppointments()->pluck('id')->all());

            $this->wizard()
                ->set('timeSlotId', $slot->id)
                ->set('screenshot', UploadedFile::fake()->image('receipt.png'))
                ->call('submitBooking')
                ->assertHasErrors('timeSlotId');
        }

        $this->assertSame(1, Appointment::count());
    }

    public function test_admins_manage_closures(): void
    {
        $this->createAppointment($this->createSlots(1)->first());

        $page = fn () => Livewire::actingAs($this->createStaff(Role::ADMIN))->test(ManageClinicClosures::class);

        $page()
            ->callAction('create', ['starts_on' => '2026-03-11', 'ends_on' => '2026-03-10'])
            ->assertHasActionErrors(['ends_on']);
        $page()
            ->callAction('create', ['starts_on' => '2026-03-11', 'ends_on' => '2026-03-12', 'reason' => 'Holiday'])
            ->assertHasNoActionErrors()
            ->assertNotified('1 appointment(s) are already booked on these days');

        $this->assertSame('Holiday', ClinicClosure::sole()->reason);
        $this->actingAs($this->doctor->user)->get('/admin/clinic-closures')->assertForbidden();
    }

    private function move(Appointment $appointment, TimeSlot $slot)
    {
        return Livewire::test(RescheduleAppointment::class, ['appointment' => $appointment])
            ->set('timeSlotId', $slot->id)
            ->call('save');
    }

    private function wizard()
    {
        return Livewire::test(BookingWizard::class)
            ->set('serviceId', $this->service->id)
            ->set('doctorId', $this->doctor->id);
    }
}
