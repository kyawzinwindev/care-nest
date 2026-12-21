<?php

namespace Tests\Feature;

use App\Enums\AppointmentStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\Role;
use App\Filament\Resources\Appointments\Pages\CreateAppointment;
use App\Filament\Resources\Appointments\Pages\EditAppointment;
use App\Filament\Resources\Appointments\Pages\ListAppointments;
use App\Filament\Resources\Branches\Pages\ManageBranches;
use App\Filament\Resources\Payments\Pages\ListPayments;
use App\Filament\Resources\Schedules\Pages\CreateSchedule;
use App\Livewire\BookingWizard\BookingWizard;
use App\Livewire\PatientAppointments;
use App\Livewire\RescheduleAppointment;
use App\Mail\AppointmentConfirmedMail;
use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Patient;
use App\Models\Schedule;
use App\Services\AppointmentCancellationService;
use App\Services\AppointmentRescheduleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\ClinicFixtures;
use Tests\TestCase;

class WalkInAndBranchTest extends TestCase
{
    use ClinicFixtures;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpClinic();
    }

    public function test_a_walk_in_without_an_account_goes_through_the_whole_visit(): void
    {
        $slots = $this->createSlots(0);
        $this->actingAs($this->createStaff(Role::ADMIN));

        // The 09:00 slot has started, which is normal for a walk-in.
        $this->travelTo('2026-03-10 02:05:00');

        $form = Livewire::test(CreateAppointment::class)
            ->callFormComponentAction('patient_id', 'createOption', [
                'name' => 'Malee Walkin',
                'phone' => '0899999999',
                'dob' => '1980-05-05',
            ])
            ->assertHasNoFormComponentActionErrors();
        $patient = Patient::whereNull('user_id')->sole();

        $form->set('data.doctor_id', $this->doctor->id)
            ->set('data.service_id', $this->service->id)
            ->set('data.schedule_id', $slots[0]->schedule_id)
            ->set('data.time_slot_id', $slots[0]->id)
            ->set('data.payment_method', PaymentMethod::CASH->value)
            ->call('create')
            ->assertHasNoFormErrors();
        $appointment = Appointment::sole();
        $this->assertSame($patient->id, $appointment->patient_id);

        Livewire::test(ListAppointments::class)->assertOk()->assertSee('Malee Walkin');
        Livewire::test(ListPayments::class)
            ->searchTable('Malee')
            ->assertCanSeeTableRecords([$appointment->payment])
            ->searchTable('somebody else')
            ->assertCanNotSeeTableRecords([$appointment->payment]);

        app(AppointmentRescheduleService::class)->reschedule($appointment, $slots[2]->id);
        $this->assertSame($slots[2]->id, $appointment->fresh()->time_slot_id);

        Livewire::actingAs($this->doctor->user)->test(EditAppointment::class, ['record' => $appointment->id])
            ->fillForm(['status' => 'finished', 'prescription' => 'Rest.'])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame(AppointmentStatus::FINISHED, $appointment->fresh()->status);
    }

    public function test_a_walk_in_can_be_cancelled_and_found_by_phone(): void
    {
        $patient = Patient::create(['name' => 'Malee Walkin', 'phone' => '0899999999', 'dob' => '1980-05-05']);
        $appointment = $this->createAppointment($this->createSlots()->first(), AppointmentStatus::CONFIRMED);
        $appointment->payment->update(['status' => PaymentStatus::PAID]);
        $appointment->update(['patient_id' => $patient->id]);
        $this->actingAs($this->createStaff(Role::ADMIN));

        $field = Livewire::test(CreateAppointment::class)
            ->instance()->form->getFlatFields(withHidden: true)['patient_id'];
        $this->assertSame([$patient->id => 'Malee Walkin (0899999999)'], $field->getSearchResults('08999'));

        app(AppointmentCancellationService::class)->cancel($appointment->fresh());
        $this->assertSame(PaymentStatus::REFUND_DUE, $appointment->payment->fresh()->status);
    }

    public function test_patients_see_where_to_go_when_the_clinic_has_branches(): void
    {
        $branch = Branch::create(['name' => 'Silom', 'address' => '1 Silom Road']);
        $slot = $this->createSlots(3)->first();
        $slot->schedule->update(['branch_id' => $branch->id]);
        $appointment = $this->createAppointment($slot, AppointmentStatus::CONFIRMED);
        $free = $slot->schedule->time_slots()->get()->last();
        $this->actingAs($appointment->patient->user);

        $wizard = Livewire::test(BookingWizard::class)
            ->set('serviceId', $this->service->id)
            ->call('selectDoctor', $this->doctor->id)
            ->set('step', 3)
            ->assertSee('Silom');
        $wizard->call('selectTimeSlot', $free->id)->set('step', 4)->assertSee('Silom, 1 Silom Road');

        Livewire::test(PatientAppointments::class)->assertSee('Silom, 1 Silom Road');
        Livewire::test(RescheduleAppointment::class, ['appointment' => $appointment])->assertSee('Silom');
        $this->assertStringContainsString('Silom, 1 Silom Road', (new AppointmentConfirmedMail($appointment))->render());
    }

    public function test_branches_are_optional_until_one_exists(): void
    {
        $this->actingAs($this->createStaff(Role::ADMIN));
        $create = fn (string $date, array $data = []) => Livewire::test(CreateSchedule::class)
            ->fillForm([
                'doctor_id' => $this->doctor->id,
                'date' => $date,
                'start_time' => '09:00',
                'end_time' => '10:00',
                'slot_duration_minutes' => 30,
                ...$data,
            ])
            ->call('create');

        $create('2026-03-11')->assertHasNoFormErrors();

        Livewire::test(ManageBranches::class)
            ->callAction('create', ['name' => 'Silom', 'is_active' => true])
            ->assertHasNoActionErrors();
        $branch = Branch::sole();

        $create('2026-03-12')->assertHasFormErrors(['branch_id']);
        $create('2026-03-12', ['branch_id' => $branch->id])->assertHasNoFormErrors();
        $this->assertSame($branch->id, Schedule::whereDate('date', '2026-03-12')->sole()->branch_id);

        Livewire::test(ManageBranches::class)->assertTableActionHidden('delete', $branch);
        $this->actingAs($this->doctor->user)->get('/admin/branches')->assertForbidden();
    }
}
