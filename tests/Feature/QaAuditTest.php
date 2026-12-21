<?php

namespace Tests\Feature;

use App\Enums\AppointmentStatus;
use App\Enums\PaymentStatus;
use App\Enums\Role;
use App\Exceptions\BookingUnavailable;
use App\Filament\Auth\Login as StaffLogin;
use App\Filament\Resources\Appointments\Pages\CreateAppointment;
use App\Filament\Resources\Appointments\Pages\EditAppointment;
use App\Filament\Resources\Payments\Pages\ListPayments;
use App\Filament\Resources\Schedules\Pages\CreateSchedule;
use App\Filament\Resources\Services\Pages\CreateService;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Livewire\Auth\ForgotPassword;
use App\Livewire\Auth\Register;
use App\Livewire\BookingWizard\BookingWizard;
use App\Livewire\UserProfile;
use App\Models\Appointment;
use App\Models\Blog;
use App\Models\ClinicClosure;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Schedule;
use App\Models\TimeSlot;
use App\Models\User;
use App\Services\AppointmentCancellationService;
use App\Services\AppointmentRescheduleService;
use App\Support\DemoMode;
use Database\Seeders\DatabaseSeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Mail\MailManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\ClinicFixtures;
use Tests\TestCase;

/**
 * Problems found by the QA audit of December 2026. The numbers match its report.
 */
class QaAuditTest extends TestCase
{
    use ClinicFixtures, RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpClinic();
        $this->admin = $this->createStaff(Role::ADMIN);
    }

    // QA-1

    public function test_a_production_showcase_needs_both_demo_settings(): void
    {
        $this->app['env'] = 'production';
        config(['clinic.demo_mode' => true]);
        $this->assertFalse(DemoMode::active());

        config(['clinic.demo_in_production' => true]);
        $this->assertTrue(DemoMode::active());

        config(['clinic.demo_mode' => false]);
        $this->assertFalse(DemoMode::active());

        $this->expectException(\RuntimeException::class);
        (new DatabaseSeeder)->run();
    }

    public function test_a_production_showcase_can_be_seeded(): void
    {
        $this->app['env'] = 'production';
        config(['clinic.demo_mode' => true, 'clinic.demo_in_production' => true]);

        (new DatabaseSeeder)->run();

        $this->assertDatabaseHas('users', ['email' => 'root@carenest.com']);
    }

    // QA-2

    public function test_thai_text_is_readable_in_the_medical_record(): void
    {
        $appointment = $this->createAppointment($this->createSlots()->first(), AppointmentStatus::CONFIRMED);
        $appointment->patient->user->update(['name' => 'สมชาย ใจดี']);
        $appointment->update(['status' => AppointmentStatus::FINISHED, 'prescription' => 'พาราเซตามอล 500 มก.']);

        $pdf = $this->actingAs($appointment->patient->user)
            ->get(route('appointments.medical-record', $appointment))
            ->assertOk()
            ->assertDownload("CareNest_Medical_Record_{$appointment->id}.pdf")
            ->streamedContent();

        // An embedded font with a character map is what makes Thai text appear.
        $this->assertStringContainsString('Garuda', $pdf);
        $this->assertStringContainsString('/ToUnicode', $pdf);
    }

    // QA-3

    public function test_a_doctor_with_open_visits_keeps_the_role(): void
    {
        $appointment = $this->createAppointment($this->createSlots()->first());
        $this->actingAs($this->admin);

        $this->editUser($this->doctor->user)
            ->fillForm(['role' => Role::ADMIN->value])
            ->call('save')
            ->assertHasFormErrors(['role']);
        $this->assertSame(Role::DOCTOR, $this->doctor->user->fresh()->role);

        app(AppointmentCancellationService::class)->cancel($appointment);

        $this->editUser($this->doctor->user)
            ->fillForm(['role' => Role::ADMIN->value])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame(Role::ADMIN, $this->doctor->user->fresh()->role);
    }

    public function test_a_former_doctor_cannot_be_booked(): void
    {
        $slot = $this->createSlots()->first();
        $wizard = $this->wizardAtPayment($slot)->set('screenshot', $this->receipt());
        $this->doctor->user->update(['role' => Role::ADMIN]);

        $wizard->call('submitBooking')->assertHasErrors('timeSlotId');
        $this->assertDatabaseCount('appointments', 0);

        $this->assertCount(0, Livewire::test(BookingWizard::class)
            ->call('selectSpecialization', 'cardiology')
            ->call('selectService', $this->service->id)
            ->instance()->doctors);
        $this->get('/')->assertDontSee($this->service->name);
    }

    // QA-4

    public function test_nobody_can_delete_themselves_or_change_their_own_role(): void
    {
        $root = $this->createStaff(Role::ROOT);

        foreach ([$root, $this->admin] as $user) {
            $this->actingAs($user);
            $role = $user->role;

            Livewire::test(ListUsers::class)->assertActionHidden(TestAction::make('delete')->table($user));
            $this->editUser($user)->assertActionHidden('delete')
                ->assertFormFieldDisabled('role')
                ->set('data.role', Role::DOCTOR->value)
                ->call('save');

            $this->assertSame($role, $user->fresh()->role);
        }
    }

    // QA-5

    public function test_the_pending_limit_is_reported_before_paying(): void
    {
        config(['clinic.booking.max_pending_per_patient' => 1]);
        $slots = $this->createSlots();
        $patient = $this->createAppointment($slots[0])->patient->user;

        $this->wizardAtPayment($slots[1], $patient)
            ->assertSet('step', 4)
            ->assertSee('maximum number of bookings');
    }

    public function test_a_time_taken_before_paying_is_reported_before_paying(): void
    {
        $slots = $this->createSlots();
        $wizard = $this->wizardAtDetails($slots[0]);
        $this->createAppointment($slots[0]);

        $wizard->call('goToStep', 5)->assertSet('step', 3)->assertHasErrors('timeSlotId')
            ->assertDontSee('We kept your receipt');
    }

    public function test_a_receipt_survives_losing_the_time(): void
    {
        $slots = $this->createSlots();
        $wizard = $this->wizardAtPayment($slots[0])->set('screenshot', $this->receipt());
        $this->createAppointment($slots[0]);

        $wizard->call('submitBooking')
            ->assertSet('step', 3)
            ->assertSee('We kept your receipt')
            ->call('selectTimeSlot', $slots[1]->id)
            ->call('goToStep', 4)
            ->call('goToStep', 5)
            ->call('submitBooking')
            ->assertHasNoErrors();

        $booked = Appointment::where('time_slot_id', $slots[1]->id)->sole();
        $this->assertNotNull($booked->payment->screenshot);
    }

    // QA-6, QA-12, QA-13

    #[TestWith([['password' => 'a'], 'password'])]
    #[TestWith([['name' => 'LONG'], 'name'])]
    #[TestWith([['email' => 'LONG'], 'email'])]
    public function test_impossible_staff_details_are_refused(array $input, string $field): void
    {
        $input = array_map(fn (string $value) => $value === 'LONG' ? str_repeat('x', 250).'@x.com' : $value, $input);

        Livewire::actingAs($this->admin)->test(CreateUser::class)
            ->fillForm(['name' => 'New', 'email' => 'new@example.com', 'password' => 'password1', 'role' => Role::ADMIN->value, ...$input])
            ->call('create')
            ->assertHasFormErrors([$field]);
    }

    #[TestWith(['name', 'LONG'])]
    #[TestWith(['price', 1000000])]
    public function test_impossible_treatments_are_refused(string $field, string|int $value): void
    {
        Livewire::actingAs($this->admin)->test(CreateService::class)
            ->fillForm(['name' => 'Check', 'description' => 'Text', 'price' => 10, 'specialization' => 'cardiology',
                $field => $value === 'LONG' ? str_repeat('x', 256) : $value])
            ->call('create')
            ->assertHasFormErrors([$field]);
    }

    public function test_the_largest_price_can_be_saved(): void
    {
        Livewire::actingAs($this->admin)->test(CreateService::class)
            ->fillForm(['name' => 'Check', 'description' => 'Text', 'price' => Payment::MAX_AMOUNT, 'specialization' => 'cardiology'])
            ->call('create')
            ->assertHasNoFormErrors();
    }

    public function test_impossible_patient_details_are_refused(): void
    {
        $patient = $this->createPatient();

        $this->actingAs($this->admin);
        $this->editUser($patient)
            ->fillForm(['patient' => ['dob' => '2030-01-01', 'weight' => -5, 'height' => 999]])
            ->call('save')
            ->assertHasFormErrors(['patient.dob', 'patient.weight', 'patient.height']);

        // QA-22
        Livewire::actingAs($patient)->test(UserProfile::class)
            ->set('dob', '0201-01-01')
            ->call('updateProfile')
            ->assertHasErrors('dob');
    }

    // QA-7, QA-11

    public function test_deleting_people_explains_what_must_be_kept(): void
    {
        $patient = $this->createAppointment($this->createSlots()->first())->patient->user;
        $this->actingAs($this->admin);

        foreach ([$this->doctor->user, $patient] as $user) {
            $this->editUser($user)->callAction('delete')->assertNotified('Cannot delete user');
            Livewire::test(ListUsers::class)->callAction(TestAction::make('delete')->table($user))->assertNotified('Cannot delete user');
            $this->assertModelExists($user);
        }
    }

    public function test_unused_accounts_can_be_deleted_and_their_articles_stay(): void
    {
        $blog = Blog::create(['title' => 'Sleep well', 'slug' => 'sleep-well', 'description' => 'Text', 'user_id' => $this->doctor->user_id]);
        $patient = $this->createPatient();
        $this->actingAs($this->admin);

        $this->editUser($this->doctor->user)->callAction('delete');
        Livewire::test(ListUsers::class)->callAction(TestAction::make('delete')->table($patient));

        $this->assertModelMissing($this->doctor->user);
        $this->assertModelMissing($patient);
        $this->assertNull($blog->fresh()->user_id);

        auth()->logout();
        $this->get('/blogs')->assertSee('CareNest team');
        $this->get('/blogs/sleep-well')->assertOk()->assertSee('CareNest team');
    }

    // QA-8

    public function test_a_mail_outage_does_not_break_the_reset_page(): void
    {
        Mail::swap(new MailManager($this->app));
        config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 9]);

        Livewire::test(ForgotPassword::class)
            ->set('email', $this->createPatient()->email)
            ->call('sendLink')
            ->assertHasNoErrors()
            ->assertSee('a reset link is on its way');
    }

    // QA-9

    public function test_the_booking_page_follows_the_status(): void
    {
        $appointment = $this->createAppointment($this->createSlots()->first());
        $this->actingAs($appointment->patient->user);
        $page = route('appointments.booked', $appointment);

        $this->get($page)->assertSee('Your time is reserved');

        app(AppointmentCancellationService::class)->cancel($appointment);

        $this->get($page)->assertSee('Booking cancelled')->assertDontSee('Your time is reserved');
    }

    // QA-10

    public function test_approving_warns_about_past_and_closed_days(): void
    {
        $slot = $this->createSlots(2)->first();
        $payment = $this->createAppointment($slot)->payment;
        $approve = TestAction::make('approve')->table($payment);
        $this->actingAs($this->admin);

        Livewire::test(ListPayments::class)->mountAction($approve)
            ->assertMountedActionModalDontSee('on leave that day');

        $closure = ClinicClosure::create(['starts_on' => $slot->schedule->date, 'ends_on' => $slot->schedule->date]);
        Livewire::test(ListPayments::class)->mountAction($approve)
            ->assertMountedActionModalSee('on leave that day');

        $closure->delete();
        $this->travel(5)->days();
        Livewire::test(ListPayments::class)->mountAction($approve)
            ->assertMountedActionModalSee('has already passed');
    }

    // QA-14

    #[TestWith([['date' => '2026-03-09'], 'already passed'])]
    #[TestWith([['date' => '2026-03-13'], 'on leave that day'])]
    #[TestWith([['slot_duration_minutes' => 90], 'no times to book'])]
    public function test_schedules_nobody_could_book_are_refused(array $input, string $reason): void
    {
        ClinicClosure::create(['starts_on' => '2026-03-13', 'ends_on' => '2026-03-13']);
        $data = ['doctor_id' => $this->doctor->id, 'date' => '2026-03-12', 'start_time' => '09:00', 'end_time' => '10:00', 'slot_duration_minutes' => 30, ...$input];

        $this->assertStringContainsString($reason, (new Schedule($data))->problem());

        Livewire::actingAs($this->admin)->test(CreateSchedule::class)
            ->fillForm($data)
            ->call('create')
            ->assertNotified('Schedule not saved');

        $this->assertDatabaseCount('schedules', 0);
    }

    // QA-24

    public function test_saving_a_schedule_locks_the_doctor(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            $this->markTestSkipped('SQLite allows one writer at a time and has no row locks.');
        }

        DB::enableQueryLog();
        Livewire::actingAs($this->admin)->test(CreateSchedule::class)
            ->fillForm(['doctor_id' => $this->doctor->id, 'date' => '2026-03-12', 'start_time' => '09:00', 'end_time' => '10:00', 'slot_duration_minutes' => 30])
            ->call('create');

        $locks = collect(DB::getQueryLog())->pluck('query')->filter(fn (string $query) => str_ends_with($query, 'for update'))->values();
        $this->assertStringContainsString('`doctors`', $locks[0]);
        $this->assertStringContainsString('`schedules`', $locks[1]);
        $this->assertDatabaseCount('schedules', 1);
    }

    // QA-15

    public function test_changing_the_treatment_removes_the_receipt(): void
    {
        $other = $this->createService(9000);
        $this->doctor->services()->attach($other);

        $this->wizardAtPayment($this->createSlots()->first())
            ->set('screenshot', $this->receipt())
            ->call('goToStep', 1)
            ->call('selectService', $other->id)
            ->assertSet('screenshot', null);
    }

    // QA-16

    public function test_a_patient_cannot_be_in_two_places_at_once(): void
    {
        $patient = $this->createAppointment($this->createSlots()->first())->patient->user;
        $this->doctor = $this->createDoctor($this->service);
        $slots = $this->createSlots();

        $this->wizardAtPayment($slots[0], $patient)->assertSet('step', 3)->assertSee('another visit at this time');

        // The next time is free, but cannot be moved into the busy one afterwards.
        $this->wizardAtPayment($slots[1], $patient)->set('screenshot', $this->receipt())->call('submitBooking')->assertHasNoErrors();
        $second = Appointment::where('time_slot_id', $slots[1]->id)->sole();

        $this->expectException(BookingUnavailable::class);
        $this->expectExceptionMessage('another visit at this time');
        app(AppointmentRescheduleService::class)->reschedule($second, $slots[0]->id);
    }

    // QA-17

    public function test_the_same_walk_in_is_not_added_twice(): void
    {
        $details = ['name' => 'Walk In', 'phone' => '0811111111', 'dob' => '1980-01-01'];
        Patient::create($details);
        $add = TestAction::make('createOption')->schemaComponent('patient_id');
        $this->actingAs($this->admin);

        Livewire::test(CreateAppointment::class)->callAction($add, $details)->assertHasFormErrors(['phone']);
        $this->assertDatabaseCount('patients', 1);

        // A relative may share the phone.
        Livewire::test(CreateAppointment::class)->callAction($add, [...$details, 'name' => 'Relative'])->assertHasNoFormErrors();
        $this->assertDatabaseCount('patients', 2);
    }

    // QA-18

    public function test_visits_are_finished_from_their_day_by_someone_who_can(): void
    {
        $appointment = $this->createAppointment($this->createSlots(5)->first(), AppointmentStatus::CONFIRMED);
        $appointment->payment->update(['status' => PaymentStatus::PAID]);
        $finish = fn () => Livewire::test(EditAppointment::class, ['record' => $appointment->id])
            ->fillForm(['status' => 'finished', 'prescription' => 'Rest.'])
            ->call('save');

        $this->actingAs($this->doctor->user);
        $finish()->assertHasFormErrors(['status']);

        $this->travel(5)->days();
        $this->actingAs($this->admin);
        $finish()->assertHasFormErrors(['status']);
        $this->assertSame(AppointmentStatus::CONFIRMED, $appointment->fresh()->status);

        $this->actingAs($this->doctor->user);
        $finish()->assertHasNoFormErrors();
        $this->assertSame(AppointmentStatus::FINISHED, $appointment->fresh()->status);
    }

    // QA-19

    public function test_changing_an_email_needs_the_password_and_a_new_confirmation(): void
    {
        Notification::fake();
        $patient = $this->createPatient();
        $old = $patient->email;

        $profile = Livewire::actingAs($patient)->test(UserProfile::class)->set('email', 'New@Example.com');
        $profile->call('updateProfile')->assertHasErrors('emailPassword');
        $this->assertSame($old, $patient->fresh()->email);

        $profile->set('emailPassword', 'password')->call('updateProfile')->assertHasNoErrors();
        $this->assertSame('new@example.com', $patient->fresh()->email);
        $this->assertNull($patient->fresh()->email_verified_at);

        // Other details need no password.
        $profile->set('name', 'Renamed')->call('updateProfile')->assertHasNoErrors();
    }

    public function test_an_email_changed_by_staff_must_be_confirmed_again(): void
    {
        Notification::fake();
        $patient = $this->createPatient();
        $this->actingAs($this->admin);

        $this->editUser($patient)->fillForm(['email' => 'other@example.com'])->call('save')->assertHasNoFormErrors();

        $this->assertNull($patient->fresh()->email_verified_at);
        Notification::assertSentTo($patient, VerifyEmail::class);
    }

    // QA-20

    public function test_malformed_links_are_ignored(): void
    {
        $this->get('/booking?specialization[]=x')->assertOk();
        $this->get('/reset-password/abc?email[]=x')->assertOk();

        Livewire::test(BookingWizard::class)->call('selectSpecialization', 'unknown')->assertOk()->assertSet('specialization', null);
    }

    public function test_steps_cannot_be_skipped_with_text(): void
    {
        Livewire::test(BookingWizard::class)->call('goToStep', '5')->assertHasErrors()->assertSet('step', 1);
    }

    // QA-21

    public function test_sign_ups_are_limited(): void
    {
        foreach (range(1, 20) as $try) {
            Livewire::test(Register::class)->call('register')->assertHasErrors('name');
        }

        Livewire::test(Register::class)->call('register')->assertHasNoErrors('name')->assertSee('Too many attempts');
    }

    public function test_capitals_in_an_email_do_not_matter(): void
    {
        $staff = User::factory()->create(['email' => 'Jane@Example.com', 'role' => Role::ADMIN]);
        $this->assertSame('jane@example.com', $staff->email);

        Livewire::test(Register::class)
            ->fill(['name' => 'Jane', 'email' => 'JANE@example.com', 'password' => 'password1', 'dob' => '1990-01-01', 'weight' => 50, 'height' => 150])
            ->call('register')
            ->assertHasErrors('email');

        Livewire::test(StaffLogin::class)
            ->fillForm(['email' => 'JANE@example.com', 'password' => 'password'])
            ->call('authenticate');
        $this->assertAuthenticatedAs($staff);
    }

    // QA-22

    public function test_admin_labels_read_normally(): void
    {
        $this->actingAs($this->admin);

        $this->get('/admin/clinic-closures')->assertSee('Holidays and leave')->assertDontSee('Holidays And Leave');
        $this->editUser($this->doctor->user)->assertSee('Cardiology')->assertDontSee('CARDIOLOGY');
    }

    private function editUser(User $user): Testable
    {
        return Livewire::test(EditUser::class, ['record' => $user->id]);
    }

    private function receipt(): UploadedFile
    {
        return UploadedFile::fake()->image('receipt.png');
    }

    private function wizardAtDetails(TimeSlot $slot, ?User $patient = null): Testable
    {
        return Livewire::actingAs($patient ?? $this->createPatient())->test(BookingWizard::class)
            ->call('selectSpecialization', 'cardiology')
            ->call('selectService', $this->service->id)
            ->call('selectDoctor', $slot->schedule->doctor_id)
            ->set('date', $slot->schedule->date->format('Y-m-d'))
            ->call('selectTimeSlot', $slot->id)
            ->call('goToStep', 4);
    }

    private function wizardAtPayment(TimeSlot $slot, ?User $patient = null): Testable
    {
        return $this->wizardAtDetails($slot, $patient)->call('goToStep', 5);
    }
}
