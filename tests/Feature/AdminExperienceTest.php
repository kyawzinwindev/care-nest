<?php

namespace Tests\Feature;

use App\Enums\AppointmentStatus;
use App\Enums\PaymentStatus;
use App\Enums\Role;
use App\Filament\Resources\Appointments\AppointmentResource;
use App\Filament\Resources\Appointments\Pages\EditAppointment;
use App\Filament\Resources\Appointments\Pages\ListAppointments;
use App\Filament\Resources\ClinicClosures\ClinicClosureResource;
use App\Filament\Resources\ClinicClosures\Pages\ManageClinicClosures;
use App\Filament\Resources\Payments\Pages\ListPayments;
use App\Filament\Resources\Payments\Pages\ViewPayment;
use App\Filament\Resources\Payments\PaymentResource;
use App\Filament\Resources\Schedules\Pages\ListSchedules;
use App\Filament\Resources\Services\Pages\ListServices;
use App\Filament\Widgets\PendingAppointmentsWidget;
use App\Filament\Widgets\StatsOverview;
use App\Filament\Widgets\TodayAppointmentsWidget;
use App\Models\ClinicClosure;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\ClinicFixtures;
use Tests\TestCase;

class AdminExperienceTest extends TestCase
{
    use ClinicFixtures;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpClinic();
        $this->actingAs($this->createStaff(Role::ADMIN));
    }

    public function test_appointments_can_be_searched_filtered_and_sorted(): void
    {
        $slots = $this->createSlots(3);
        $late = $this->createAppointment($slots[0]);
        $late->patient->user->update(['name' => 'Malee Srisuk']);
        $soon = $this->createAppointment($this->createSlots(1)->first(), AppointmentStatus::CONFIRMED);
        $soon->patient->user->update(['name' => 'Arthit Chaiya']);

        Livewire::test(ListAppointments::class)
            ->assertSee('Fri, Mar 13, 2026')
            ->assertSee('09:00 - 09:30')
            ->assertDontSee('2026-03-13 00:00:00')
            ->sortTable('time_slot.schedule.date')
            ->assertCanSeeTableRecords([$soon, $late], inOrder: true)
            ->searchTable('Malee')
            ->assertCanSeeTableRecords([$late])
            ->assertCanNotSeeTableRecords([$soon])
            ->searchTable($this->doctor->user->name)
            ->assertCanSeeTableRecords([$soon, $late])
            ->searchTable('')
            ->filterTable('status', AppointmentStatus::CONFIRMED->value)
            ->assertCanNotSeeTableRecords([$late])
            ->resetTableFilters()
            ->filterTable('visit', ['from' => '2026-03-12', 'until' => '2026-03-13'])
            ->assertCanSeeTableRecords([$late])
            ->assertCanNotSeeTableRecords([$soon]);
    }

    public function test_a_doctors_search_never_shows_another_doctors_appointments(): void
    {
        $mine = $this->createAppointment($this->createSlots()->first());
        $me = $this->doctor;
        $this->doctor = $this->createDoctor($this->service);
        $other = $this->createAppointment($this->createSlots()->first());

        Livewire::actingAs($me->user)->test(ListAppointments::class)
            ->searchTable('Consultation')
            ->assertCanSeeTableRecords([$mine])
            ->assertCanNotSeeTableRecords([$other]);
        $this->assertSame('1', AppointmentResource::getNavigationBadge());
    }

    public function test_dashboard_lists_open_the_work_soonest_first(): void
    {
        $slots = $this->createSlots(0);
        $second = $this->createAppointment($slots[2]);
        $first = $this->createAppointment($slots[1]);

        foreach ([TodayAppointmentsWidget::class, PendingAppointmentsWidget::class] as $widget) {
            Livewire::test($widget)
                ->assertCanSeeTableRecords([$first, $second], inOrder: true)
                ->assertSee("/admin/appointments/{$first->id}/edit")
                ->assertTableActionHasUrl('payment', PaymentResource::getUrl('view', ['record' => $first->payment]), $first);
            Livewire::actingAs($this->doctor->user)->test($widget)->assertTableActionHidden('payment', $first);
            $this->actingAs($this->createStaff(Role::ADMIN));
        }

        Livewire::test(StatsOverview::class)->assertSee('filters%5Bstatus%5D%5Bvalue%5D=pending', false);
    }

    public function test_the_receipt_and_amount_are_shown_while_approving(): void
    {
        $payment = $this->createAppointment($this->createSlots()->first())->payment;
        $payment->update(['screenshot' => 'payments/r.png']);

        Livewire::test(ListPayments::class)
            ->mountTableAction('approve', $payment)
            ->assertMountedActionModalSee(['Check that the receipt shows this exact amount', 'THB 1,500.00'])
            ->assertMountedActionModalSeeHtml('alt="Payment receipt"');

        Livewire::test(ViewPayment::class, ['record' => $payment->id])
            ->callAction('approve')
            ->assertNotified('Payment approved and appointment confirmed')
            ->assertActionHidden('approve');
        $this->assertSame(PaymentStatus::PAID, $payment->fresh()->status);
        $this->assertSame(AppointmentStatus::CONFIRMED, $payment->appointment->fresh()->status);
    }

    public function test_editing_shows_the_visit_as_text_instead_of_locked_fields(): void
    {
        $appointment = $this->createAppointment($this->createSlots()->first());

        $page = Livewire::test(EditAppointment::class, ['record' => $appointment->id])
            ->assertSee('use Reschedule in the appointments list')
            ->assertSee('Wed, Mar 11, 2026, 09:00 - 09:30')
            ->assertFormFieldHidden('patient_id')
            ->assertFormFieldHidden('time_slot_id');

        $page->fillForm(['status' => 'cancelled'])->call('save')->assertHasNoFormErrors();
        $this->assertSame(AppointmentStatus::CANCELLED, $appointment->fresh()->status);
    }

    public function test_the_holiday_form_warns_before_saving(): void
    {
        $this->createAppointment($this->createSlots(1)->first());

        Livewire::test(ManageClinicClosures::class)
            ->mountAction('create')
            ->setActionData(['starts_on' => '2026-03-11', 'ends_on' => '2026-03-11'])
            ->assertMountedActionModalSee('1 appointment(s) are already booked on these days')
            ->setActionData(['starts_on' => '2026-03-20', 'ends_on' => '2026-03-20'])
            ->assertMountedActionModalDontSee('already booked on these days');

        $closure = ClinicClosure::create(['doctor_id' => $this->doctor->id, 'starts_on' => '2026-03-11', 'ends_on' => '2026-03-11']);
        $this->get(ClinicClosureResource::affectedUrl($closure))
            ->assertOk()
            ->assertSee('Visits from 2026-03-11');
    }

    public function test_lists_show_currency_and_free_times(): void
    {
        $this->createAppointment($this->createSlots()->first());

        Livewire::test(ListServices::class)->assertSee('THB')->assertSee('1,500.00');
        Livewire::test(ListSchedules::class)->assertSee('3 of 4')->assertSee('30 min');
        $this->get('/admin')->assertSee('Daily work')->assertSee('Clinic setup');
    }
}
