<?php

namespace Tests\Feature;

use App\Enums\AppointmentStatus;
use App\Enums\Role;
use App\Exceptions\InvalidAppointmentTransition;
use App\Filament\Resources\Appointments\Pages\EditAppointment;
use App\Filament\Resources\Appointments\Pages\ListAppointments;
use App\Filament\Resources\AuditLogs\Pages\ListAuditLogs;
use App\Models\Appointment;
use App\Models\AuditLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use LogicException;
use Tests\ClinicFixtures;
use Tests\TestCase;

class ClinicalRecordTest extends TestCase
{
    use ClinicFixtures;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpClinic();
    }

    public function test_crafted_requests_cannot_rewrite_a_closed_record(): void
    {
        $appointment = $this->finishedAppointment();
        $other = $this->createDoctor($this->service);

        foreach ([$this->createStaff(Role::ADMIN), $this->doctor->user] as $user) {
            Livewire::actingAs($user)->test(EditAppointment::class, ['record' => $appointment->id])
                ->set('data.status', AppointmentStatus::PENDING->value)
                ->set('data.prescription', 'Forged')
                ->set('data.doctor_id', $other->id)
                ->call('save');
        }

        $appointment->refresh();
        $this->assertSame(AppointmentStatus::FINISHED, $appointment->status);
        $this->assertSame('Rest.', $appointment->prescription);
        $this->assertSame($this->doctor->id, $appointment->doctor_id);

        $this->expectException(InvalidAppointmentTransition::class);
        $appointment->update(['prescription' => 'Forged']);
    }

    public function test_an_admin_cannot_write_clinical_notes_on_an_open_record(): void
    {
        $appointment = $this->createAppointment($this->createSlots()->first(), AppointmentStatus::CONFIRMED);

        Livewire::actingAs($this->createStaff(Role::ADMIN))
            ->test(EditAppointment::class, ['record' => $appointment->id])
            ->set('data.prescription', 'Forged')
            ->call('save');

        $this->assertNull($appointment->fresh()->prescription);
    }

    public function test_changes_are_logged_with_their_author_and_encrypted(): void
    {
        $appointment = $this->createAppointment($this->createSlots(0)->first(), AppointmentStatus::CONFIRMED);

        Livewire::actingAs($this->doctor->user)->test(EditAppointment::class, ['record' => $appointment->id])
            ->fillForm(['status' => 'finished', 'prescription' => 'Private note'])
            ->call('save')
            ->assertHasNoFormErrors();

        $log = AuditLog::where('event', 'updated')->whereMorphedTo('subject', $appointment)->sole();
        $this->assertSame($this->doctor->user_id, $log->user_id);
        $this->assertEquals(['old' => 'confirmed', 'new' => 'finished'], $log->changes['status']);
        $this->assertEquals(['old' => null, 'new' => 'Private note'], $log->changes['prescription']);
        $this->assertStringNotContainsString('Private note', DB::table('audit_logs')->find($log->id)->changes);

        $this->expectException(LogicException::class);
        $log->delete();
    }

    public function test_reading_clinical_notes_is_logged(): void
    {
        $appointment = $this->finishedAppointment();

        Livewire::actingAs($this->doctor->user)->test(EditAppointment::class, ['record' => $appointment->id]);
        $patient = $appointment->patient->user;
        $url = route('appointments.medical-record', $appointment);

        $patient->forceFill(['email_verified_at' => null])->save();
        $this->actingAs($patient)->get($url)->assertRedirect('/verify-email');

        $patient->markEmailAsVerified();
        $this->get($url)->assertOk();

        $this->assertSame(1, AuditLog::where('event', 'clinical_notes_viewed')->count());
        $this->assertSame(1, AuditLog::where('event', 'medical_record_downloaded')->count());
    }

    public function test_only_root_can_read_the_audit_log(): void
    {
        $this->finishedAppointment();

        Livewire::actingAs($this->createStaff(Role::ROOT))->test(ListAuditLogs::class)
            ->assertOk()
            ->assertSee('Appointment #');
        $this->actingAs($this->createStaff(Role::ADMIN))->get('/admin/audit-logs')->assertForbidden();
    }

    public function test_deleting_archives_the_record_and_bulk_delete_spares_open_ones(): void
    {
        [$first, $second] = $this->createSlots()->take(2)->all();
        $finished = $this->finishedAppointment($first);
        $payment = $finished->payment;
        $open = $this->createAppointment($second);
        $table = Livewire::actingAs($this->createStaff(Role::ROOT))->test(ListAppointments::class);

        $table->callTableBulkAction('delete', [$finished, $open]);

        $this->assertNotNull(Appointment::find($open->id));
        $this->assertSoftDeleted($finished);
        $this->assertSoftDeleted($payment);

        $table->filterTable('trashed', false)->callTableAction('restore', $finished);

        $this->assertSame('Rest.', Appointment::find($finished->id)->prescription);
        $this->assertNotNull($finished->fresh()->payment);
    }

    private function finishedAppointment($slot = null): Appointment
    {
        $appointment = $this->createAppointment(
            $slot ?? $this->createSlots()->first(),
            AppointmentStatus::CONFIRMED,
        );
        $appointment->update(['status' => AppointmentStatus::FINISHED, 'prescription' => 'Rest.']);

        return $appointment;
    }
}
