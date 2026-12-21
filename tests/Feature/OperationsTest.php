<?php

namespace Tests\Feature;

use App\Enums\AppointmentStatus;
use App\Enums\PaymentStatus;
use App\Enums\Role;
use App\Enums\TimeSlotStatus;
use App\Filament\Resources\Appointments\Pages\CreateAppointment;
use App\Filament\Resources\Appointments\Pages\ListAppointments;
use App\Filament\Widgets\StatsOverview;
use App\Filament\Widgets\TodayAppointmentsWidget;
use App\Livewire\BookingWizard\BookingWizard;
use App\Mail\AppointmentConfirmedMail;
use App\Models\Appointment;
use App\Models\Blog;
use App\Notifications\AppointmentCancelledNotification;
use App\Services\PaymentApprovalService;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\ClinicFixtures;
use Tests\TestCase;

class OperationsTest extends TestCase
{
    use ClinicFixtures;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpClinic();
    }

    public function test_a_patient_can_only_hold_a_few_unreviewed_bookings(): void
    {
        config(['clinic.booking.max_pending_per_patient' => 2]);
        $this->actingAs($this->createPatient());
        $slots = $this->createSlots();

        foreach ($slots as $slot) {
            $wizard = Livewire::test(BookingWizard::class)
                ->set('serviceId', $this->service->id)
                ->set('doctorId', $this->doctor->id)
                ->set('timeSlotId', $slot->id)
                ->set('screenshot', UploadedFile::fake()->image('receipt.png'))
                ->call('submitBooking');
        }

        $wizard->assertSee('maximum number of bookings');
        $this->assertSame(2, Appointment::count());
        $this->assertSame(TimeSlotStatus::AVAILABLE, $slots->last()->fresh()->status);
    }

    public function test_unreviewed_bookings_expire_only_when_turned_on(): void
    {
        Notification::fake();
        [$first, $second] = $this->createSlots(5)->take(2)->all();
        $old = $this->createAppointment($first);
        $this->travel(49)->hours();
        $recent = $this->createAppointment($second);

        $this->artisan('bookings:expire-pending')->assertSuccessful();
        $this->assertSame(AppointmentStatus::PENDING, $old->fresh()->status);

        config(['clinic.booking.pending_expiry_hours' => 48]);
        $this->artisan('bookings:expire-pending')->assertSuccessful();

        $this->assertSame(AppointmentStatus::CANCELLED, $old->fresh()->status);
        $this->assertSame(PaymentStatus::PENDING, $old->payment->fresh()->status);
        $this->assertSame(TimeSlotStatus::AVAILABLE, $first->fresh()->status);
        $this->assertSame(AppointmentStatus::PENDING, $recent->fresh()->status);
        Notification::assertSentTo($old->patient->user, AppointmentCancelledNotification::class);
    }

    public function test_emails_wait_for_the_transaction_to_commit(): void
    {
        $appointment = $this->createAppointment($this->createSlots()->first());

        $this->assertInstanceOf(ShouldQueueAfterCommit::class, new AppointmentConfirmedMail($appointment));
        $this->assertInstanceOf(ShouldQueueAfterCommit::class, new AppointmentCancelledNotification($appointment));

        app(PaymentApprovalService::class)->approve($appointment->payment);
        Mail::assertQueued(AppointmentConfirmedMail::class, 1);
        $this->assertStringContainsString(
            'Mar 11, 2026 at 09:00',
            $appointment->patient->user->notifications()->sole()->message,
        );
    }

    public function test_staff_can_find_a_patient_by_name_or_email(): void
    {
        $patient = $this->createPatient();
        $patient->update(['name' => 'Somchai Test', 'email' => 'somchai@example.com']);
        // A fixed name, because random ones such as "Chaim" can match the search.
        $this->createPatient()->update(['name' => 'Other Patient', 'email' => 'other@example.com']);

        $field = Livewire::actingAs($this->createStaff(Role::ADMIN))->test(CreateAppointment::class)
            ->instance()->form->getFlatFields(withHidden: true)['patient_id'];

        foreach (['chai', 'somchai@'] as $search) {
            $this->assertSame([$patient->patient->id], array_keys($field->getSearchResults($search)));
        }
    }

    public function test_doctors_only_see_their_own_patients_in_the_filter(): void
    {
        $mine = $this->createAppointment($this->createSlots()->first())->patient_id;
        $stranger = $this->createPatient()->patient->id;

        $this->assertSame([$mine], $this->patientFilterIds($this->doctor->user));
        $this->assertEqualsCanonicalizing([$mine, $stranger], $this->patientFilterIds($this->createStaff(Role::ADMIN)));
    }

    public function test_today_follows_the_clinic_clock_and_ignores_cancelled_visits(): void
    {
        [$first, $second, $third] = $this->createSlots(0)->take(3)->all();
        $this->createAppointment($first);
        $this->createAppointment($second);
        $this->createAppointment($third, AppointmentStatus::CANCELLED);
        $this->createAppointment($this->createSlots(1)->first());
        $this->actingAs($this->createStaff(Role::ADMIN));

        // 00:30 on March 10 in Bangkok, but still March 9 in UTC.
        $this->travelTo('2026-03-09 17:30:00');

        $this->assertSame(2, Appointment::today()->count());
        Livewire::test(StatsOverview::class)->assertOk();

        DB::enableQueryLog();
        Livewire::test(TodayAppointmentsWidget::class)->call('loadTable')->assertCountTableRecords(2);
        $slotQueries = collect(DB::getQueryLog())
            ->filter(fn (array $query) => str_starts_with($query['query'], 'select * from "time_slots"')
                || str_starts_with($query['query'], 'select * from `time_slots`'));
        $this->assertLessThanOrEqual(2, $slotQueries->count());
    }

    public function test_blog_content_is_sanitised_when_shown(): void
    {
        Blog::create([
            'title' => 'Post',
            'slug' => 'post',
            'description' => '<p>Safe</p><img src="x" onerror="alert(1)"><script>alert(2)</script>',
            'user_id' => $this->doctor->user_id,
        ]);

        $this->get('/blogs/post')
            ->assertOk()
            ->assertSee('<p>Safe</p>', false)
            ->assertDontSee('onerror', false)
            ->assertDontSee('alert(2)', false);
    }

    /**
     * @return array<int, int>
     */
    private function patientFilterIds($user): array
    {
        return array_keys(Livewire::actingAs($user)->test(ListAppointments::class)
            ->instance()->getTableFiltersForm()->getFlatFields(withHidden: true)['patient.value']->getOptions());
    }
}
