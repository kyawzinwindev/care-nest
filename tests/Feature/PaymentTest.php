<?php

namespace Tests\Feature;

use App\Enums\AppointmentStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\Role;
use App\Enums\TimeSlotStatus;
use App\Filament\Resources\Appointments\Pages\CreateAppointment;
use App\Filament\Resources\Payments\Pages\ListPayments;
use App\Filament\Resources\Payments\Pages\ViewPayment;
use App\Livewire\BookingWizard\BookingWizard;
use App\Livewire\PatientAppointments;
use App\Models\Appointment;
use App\Notifications\AppointmentCancelledNotification;
use App\Services\AppointmentCancellationService;
use App\Services\PromptPayQr;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\ClinicFixtures;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use ClinicFixtures;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpClinic();
    }

    public function test_the_promptpay_payload_matches_a_known_example(): void
    {
        $this->assertSame(
            '00020101021229370016A000000677010111011300660000000005802TH530376454044.226304E469',
            (new PromptPayQr)->payload('000-000-0000', 4.22),
        );
    }

    public function test_the_wizard_offers_only_configured_payment_methods(): void
    {
        $this->actingAs($this->createPatient());
        $wizard = fn () => Livewire::test(BookingWizard::class)->set('serviceId', $this->service->id)->set('step', 5);

        $wizard()->assertSee('data:image/svg+xml;base64', false)->assertDontSee('Bank transfer');

        config(['clinic.payment.promptpay_id' => null, 'clinic.payment.account_number' => '111-2-33333-4']);
        $wizard()->assertSee('111-2-33333-4')->assertDontSee('PromptPay QR');

        config(['clinic.payment.account_number' => null]);
        $wizard()
            ->assertSee('Online payment is not available')
            ->set('screenshot', UploadedFile::fake()->image('receipt.png'))
            ->call('submitBooking')
            ->assertHasErrors('paymentMethod');
        $this->assertSame(0, Appointment::count());
    }

    public function test_only_staff_who_manage_payments_can_open_a_receipt(): void
    {
        $appointment = $this->createAppointment($this->createSlots()->first());
        Storage::disk('local')->put('payments/r.png', 'image');
        $appointment->payment->update(['screenshot' => 'payments/r.png']);
        $url = $appointment->payment->receiptUrl();

        $this->get($url)->assertRedirect('/login');
        $this->actingAs($this->createPatient())->get($url)->assertForbidden();
        $this->actingAs($this->doctor->user)->get($url)->assertForbidden();
        $this->actingAs($this->createStaff(Role::ADMIN))->get($url)->assertOk();
    }

    public function test_the_payment_page_shows_the_receipt_and_has_no_editable_status(): void
    {
        $payment = $this->createAppointment($this->createSlots()->first())->payment;
        $payment->update(['screenshot' => 'payments/r.png']);
        $this->actingAs($this->createStaff(Role::ADMIN));

        Livewire::test(ViewPayment::class, ['record' => $payment->id])->assertOk()->assertSee($payment->receiptUrl());
        Livewire::test(ListPayments::class)->assertOk()->assertSee($payment->receiptUrl());
        $this->get("/admin/payments/{$payment->id}/edit")->assertNotFound();
    }

    public function test_existing_public_receipts_can_be_moved(): void
    {
        Storage::disk('public')->put('payments/old.png', 'image');

        $this->artisan('receipts:secure')->assertSuccessful();

        Storage::disk('public')->assertMissing('payments/old.png');
        $this->assertSame('image', Storage::disk('local')->get('payments/old.png'));
    }

    public function test_cancelling_a_paid_appointment_tracks_the_refund_until_it_is_sent(): void
    {
        $appointment = $this->paidAppointment(3);

        Livewire::actingAs($appointment->patient->user)->test(PatientAppointments::class)
            ->call('cancelAppointment', $appointment->id);

        $this->assertSame(AppointmentStatus::CANCELLED, $appointment->fresh()->status);
        $this->assertSame(PaymentStatus::REFUND_DUE, $appointment->payment->fresh()->status);
        $this->assertStringContainsString('due for a full refund', $this->cancellationEmail($appointment));

        Livewire::actingAs($this->createStaff(Role::ADMIN))->test(ListPayments::class)
            ->callTableAction('refunded', $appointment->payment);

        $this->assertSame(PaymentStatus::REFUNDED, $appointment->payment->fresh()->status);
    }

    public function test_an_unverified_payment_is_never_promised_a_refund_but_can_be_marked_as_due(): void
    {
        $appointment = $this->createAppointment($this->createSlots()->first());
        Livewire::actingAs($appointment->patient->user)->test(PatientAppointments::class)
            ->call('cancelAppointment', $appointment->id);

        $this->assertStringNotContainsString('due for a full refund', $this->cancellationEmail($appointment));

        Livewire::actingAs($this->createStaff(Role::ADMIN))->test(ListPayments::class)
            ->callTableAction('refund_due', $appointment->payment);
        $this->assertSame(PaymentStatus::REFUND_DUE, $appointment->payment->fresh()->status);
    }

    public function test_patients_cannot_cancel_late_but_staff_can(): void
    {
        $appointment = $this->paidAppointment(0);
        $cancel = fn () => Livewire::test(PatientAppointments::class)->call('cancelAppointment', $appointment->id);

        $this->actingAs($appointment->patient->user);
        $cancel();
        $this->assertSame(AppointmentStatus::CONFIRMED, $appointment->fresh()->status);

        $this->travel(5)->days();
        $cancel()->assertSee('already started');
        $this->assertSame(PaymentStatus::PAID, $appointment->payment->fresh()->status);

        $this->actingAs($this->createStaff(Role::ADMIN));
        app(AppointmentCancellationService::class)->cancel($appointment->fresh());
        $this->assertSame(PaymentStatus::REFUND_DUE, $appointment->payment->fresh()->status);
    }

    public function test_an_admin_can_book_a_cash_appointment_without_a_receipt(): void
    {
        $slot = $this->createSlots()->first();
        $this->bookAsAdmin($slot)->assertHasNoFormErrors();

        $appointment = Appointment::sole();
        $this->assertSame(AppointmentStatus::CONFIRMED, $appointment->status);
        $this->assertSame(PaymentMethod::CASH, $appointment->payment->method);
        $this->assertSame(PaymentStatus::PAID, $appointment->payment->status);
        $this->assertSame(TimeSlotStatus::BOOKED, $slot->fresh()->status);

        $this->bookAsAdmin($slot);
        $this->assertSame(1, Appointment::count());
    }

    private function bookAsAdmin($slot)
    {
        return Livewire::actingAs($this->createStaff(Role::ADMIN))->test(CreateAppointment::class)
            ->set('data.patient_id', $this->createPatient()->patient->id)
            ->set('data.doctor_id', $this->doctor->id)
            ->set('data.service_id', $this->service->id)
            ->set('data.schedule_id', $slot->schedule_id)
            ->set('data.time_slot_id', $slot->id)
            ->set('data.payment_method', PaymentMethod::CASH->value)
            ->call('create');
    }

    private function paidAppointment(int $daysAhead): Appointment
    {
        $appointment = $this->createAppointment(
            $this->createSlots($daysAhead)->first(),
            AppointmentStatus::CONFIRMED,
        );
        $appointment->payment->update(['status' => PaymentStatus::PAID]);

        return $appointment;
    }

    private function cancellationEmail(Appointment $appointment): string
    {
        $user = $appointment->patient->user;

        return (string) (new AppointmentCancelledNotification($appointment->fresh()))->toMail($user)->render();
    }
}
