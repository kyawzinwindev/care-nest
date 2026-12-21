<?php

namespace Tests\Feature;

use App\Enums\AppointmentStatus;
use App\Enums\PaymentStatus;
use App\Livewire\BookingWizard\BookingWizard;
use App\Livewire\PatientAppointments;
use App\Livewire\RescheduleAppointment;
use App\Models\Appointment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\ClinicFixtures;
use Tests\TestCase;

class BookingExperienceTest extends TestCase
{
    use ClinicFixtures;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpClinic();
    }

    public function test_a_finished_booking_ends_on_a_confirmation_page_only_its_owner_can_see(): void
    {
        $appointment = $this->createAppointment($this->createSlots()->first());
        $url = "/appointments/{$appointment->id}/booked";

        $this->get($url)->assertRedirect('/login');
        $this->actingAs($this->createPatient())->get($url)->assertForbidden();
        $this->actingAs($appointment->patient->user)->get($url)
            ->assertOk()
            ->assertSee('Booking received')
            ->assertSee('Wednesday, Mar 11, 2026, 09:00 - 09:30')
            ->assertSee('What happens next');
    }

    public function test_choices_survive_a_refresh_and_are_cleared_after_booking(): void
    {
        $slot = $this->createSlots()->first();
        $this->actingAs($this->createPatient());
        $this->wizardAtTimes()->call('selectTimeSlot', $slot->id)->call('goToStep', 4)->call('goToStep', 5);

        $wizard = Livewire::test(BookingWizard::class)
            ->assertSet('step', 5)
            ->assertSet('timeSlotId', $slot->id)
            ->assertSet('date', '2026-03-11');

        $wizard->set('screenshot', UploadedFile::fake()->image('receipt.png'))->call('submitBooking')->assertHasNoErrors();
        Livewire::test(BookingWizard::class)->assertSet('step', 1)->assertSet('serviceId', null);
    }

    public function test_saved_choices_that_are_no_longer_possible_are_dropped(): void
    {
        $slot = $this->createSlots()->first();
        $this->actingAs($this->createPatient());
        $this->wizardAtTimes()->call('selectTimeSlot', $slot->id)->call('goToStep', 4)->call('goToStep', 5);
        $this->createAppointment($slot);

        Livewire::test(BookingWizard::class)->assertSet('step', 3)->assertSet('timeSlotId', null);
    }

    public function test_signing_up_in_the_wizard_continues_at_payment(): void
    {
        $slot = $this->createSlots()->first();

        $wizard = $this->wizardAtTimes()->call('selectTimeSlot', $slot->id)->call('goToStep', 4);
        $wizard->call('goToStep', 5)
            ->assertSee('The full name field is required.')
            ->assertSee('The date of birth field is required.')
            ->assertDontSee('register name');

        $wizard->set('registerName', 'New Patient')
            ->set('registerEmail', 'new@example.com')
            ->set('registerPassword', 'password')
            ->set('dob', '1990-01-01')->set('weight', '70')->set('height', '170')
            ->call('goToStep', 5)
            ->assertHasNoErrors()
            ->assertRedirect('/booking');

        $this->assertAuthenticatedAs(User::firstWhere('email', 'new@example.com'));
        $this->get('/booking')->assertOk()->assertSee('Complete booking')->assertSee('new@example.com');
    }

    public function test_the_first_day_with_a_free_time_is_selected(): void
    {
        foreach ($this->createSlots(1) as $slot) {
            $this->createAppointment($slot);
        }
        $free = $this->createSlots(2)->first();

        $wizard = $this->wizardAtTimes()->assertSet('date', '2026-03-12');
        $this->assertMatchesRegularExpression('/set\(\'date\', \'2026-03-12\'\)"\s+aria-pressed="true"/', $wizard->html());
        $this->assertMatchesRegularExpression('/set\(\'date\', \'2026-03-11\'\)"\s+aria-pressed="false"/', $wizard->html());
        $wizard->call('goToStep', 2)->assertSee('Next free: Thu, Mar 12 at 09:00');

        $appointment = Appointment::first();
        $this->actingAs($appointment->patient->user);
        Livewire::test(RescheduleAppointment::class, ['appointment' => $appointment])
            ->assertSet('date', '2026-03-12')
            ->assertSeeHtml("\$set('timeSlotId', {$free->id})");
    }

    public function test_doctors_without_free_times_say_so(): void
    {
        Livewire::test(BookingWizard::class)
            ->call('selectSpecialization', 'cardiology')
            ->call('selectService', $this->service->id)
            ->assertSee('No free times right now');
    }

    public function test_booking_is_closed_from_the_first_step_when_no_payment_is_set_up(): void
    {
        config(['clinic.payment.promptpay_id' => null]);

        Livewire::test(BookingWizard::class)
            ->assertSee('Online booking is closed')
            ->call('selectSpecialization', 'cardiology')
            ->call('selectService', $this->service->id)
            ->assertSet('step', 1);
    }

    public function test_demo_mode_completes_a_booking_with_a_sample_receipt(): void
    {
        config(['clinic.payment.promptpay_id' => null, 'clinic.demo_mode' => true]);
        $slot = $this->createSlots()->first();
        $this->actingAs($this->createPatient());
        $this->get('/')->assertSee('Demo site');

        $this->wizardAtPayment($slot->id)
            ->assertSee('there is nothing to pay')
            ->assertDontSee('data:image/svg+xml;base64', false)
            ->set('useSampleReceipt', true)
            ->call('submitBooking')
            ->assertHasNoErrors();

        Storage::disk('local')->assertExists(Appointment::sole()->payment->screenshot);
    }

    public function test_a_rejected_file_is_dropped_and_does_not_block_the_booking(): void
    {
        $slot = $this->createSlots()->first();
        $this->actingAs($this->createPatient());

        $wizard = $this->wizardAtPayment($slot->id);
        $wizard->call('submitBooking')->assertHasErrors('screenshot')->assertSee('The receipt field is required.');
        $wizard->set('screenshot', UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf'))
            ->assertHasErrors('screenshot')
            ->assertSet('screenshot', null);

        config(['clinic.demo_mode' => true]);
        $wizard->set('useSampleReceipt', true)->assertHasNoErrors()->call('submitBooking')->assertHasNoErrors();
        $this->assertSame(1, Appointment::count());
    }

    /**
     * Livewire puts back the state a button had before an upload, so a button that starts disabled stays disabled.
     */
    public function test_the_complete_button_starts_enabled_and_the_loading_message_hidden(): void
    {
        $slot = $this->createSlots()->first();
        $this->actingAs($this->createPatient());
        $html = $this->wizardAtPayment($slot->id)->html();

        preg_match('/<button[^>]*wire:click="submitBooking"[^>]*>|<button[^>]*wire:target="submitBooking[^>]*>/', $html, $button);
        $this->assertNotEmpty($button);
        $this->assertDoesNotMatchRegularExpression('/\sdisabled(=|\s|>)/', $button[0]);
        $this->assertMatchesRegularExpression('/wire:loading\.delay[^>]*style="display: none"/', $html);
    }

    public function test_the_sample_receipt_is_refused_outside_demo_mode_and_in_production(): void
    {
        $slot = $this->createSlots()->first();
        $this->actingAs($this->createPatient());
        $attempt = fn () => $this->wizardAtPayment($slot->id)
            ->set('useSampleReceipt', true)
            ->call('submitBooking')
            ->assertHasErrors('screenshot');

        $attempt();

        config(['clinic.demo_mode' => true]);
        $this->app->detectEnvironment(fn () => 'production');
        $attempt();
        $this->get('/')->assertDontSee('Demo site');
        $this->assertSame(0, Appointment::count());
    }

    public function test_appointments_are_split_and_cancelling_explains_the_refund(): void
    {
        $slots = $this->createSlots(5);
        $later = $this->createAppointment($slots[2], AppointmentStatus::CONFIRMED);
        $later->payment->update(['status' => PaymentStatus::PAID]);
        $patient = $later->patient;
        $sooner = $this->createAppointment($slots[0]);
        $done = $this->createAppointment($slots[1], AppointmentStatus::CANCELLED);
        Appointment::whereKey([$sooner->id, $done->id])->update(['patient_id' => $patient->id]);
        $strangers = $this->createAppointment($slots[3]);
        $this->actingAs($patient->user);

        $page = Livewire::test(PatientAppointments::class);
        $this->assertSame([$sooner->id, $later->id], $page->instance()->upcoming->pluck('id')->all());
        $this->assertSame([$done->id], $page->instance()->past->pluck('id')->all());

        $page->call('askToCancel', $strangers->id)->assertDontSee('Cancel this visit?');
        $page->call('askToCancel', $later->id)
            ->assertSee('Cancel this visit?')
            ->assertSee('THB 1,500.00 will be marked for a full refund')
            ->call('cancelAppointment', $later->id)
            ->assertDontSee('Cancel this visit?')
            ->assertSee('cancelled successfully');
        $this->assertSame(PaymentStatus::REFUND_DUE, $later->payment->fresh()->status);
    }

    private function wizardAtTimes(): Testable
    {
        return Livewire::test(BookingWizard::class)
            ->call('startOver')
            ->call('selectSpecialization', 'cardiology')
            ->call('selectService', $this->service->id)
            ->call('selectDoctor', $this->doctor->id)
            ->assertSet('step', 3);
    }

    private function wizardAtPayment(int $slotId): Testable
    {
        return $this->wizardAtTimes()
            ->call('selectTimeSlot', $slotId)
            ->call('goToStep', 4)
            ->call('goToStep', 5)
            ->assertSet('step', 5);
    }
}
