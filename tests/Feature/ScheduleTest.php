<?php

namespace Tests\Feature;

use App\Enums\AppointmentStatus;
use App\Enums\Role;
use App\Filament\Resources\Schedules\Pages\CreateSchedule;
use App\Filament\Resources\Schedules\Pages\EditSchedule;
use App\Filament\Resources\Schedules\Pages\ListSchedules;
use App\Livewire\BookingWizard\BookingWizard;
use App\Models\Schedule;
use App\Models\TimeSlot;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Livewire\Livewire;
use Tests\ClinicFixtures;
use Tests\TestCase;

class ScheduleTest extends TestCase
{
    use ClinicFixtures;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpClinic();
    }

    public function test_slot_length_must_be_sensible(): void
    {
        foreach ([0, -5, 4, 500] as $minutes) {
            $this->create('09:00', '12:00', $minutes)->assertHasFormErrors(['slot_duration_minutes']);
        }

        $this->assertSame(0, Schedule::count());

        $this->expectException(InvalidArgumentException::class);
        Schedule::create([
            'doctor_id' => $this->doctor->id,
            'date' => '2026-03-11',
            'start_time' => '09:00:00',
            'end_time' => '10:00:00',
            'slot_duration_minutes' => 0,
        ]);
    }

    public function test_slots_fill_the_schedule_without_running_past_the_end(): void
    {
        $this->create('09:00', '10:45', 30)->assertHasNoFormErrors();

        $this->assertSame(
            ['09:00:00', '09:30:00', '10:00:00'],
            TimeSlot::orderBy('start_time')->pluck('start_time')->all(),
        );
    }

    public function test_overlapping_schedules_are_refused_but_split_shifts_are_allowed(): void
    {
        $this->create('09:00', '12:00');
        $this->create('11:00', '13:00');
        $this->create('09:30', '10:00');
        $this->assertSame(1, Schedule::count());

        $this->create('12:00', '13:00');
        $this->create('14:00', '15:00');
        $this->assertSame(3, Schedule::count());

        $other = $this->createDoctor($this->service);
        $this->create('09:00', '12:00', 30, $other->id);
        $this->assertSame(4, Schedule::count());
    }

    public function test_patients_see_every_shift_of_the_day(): void
    {
        $this->create('09:00', '10:00');
        $this->create('14:00', '15:00');

        $wizard = Livewire::actingAs($this->createPatient())->test(BookingWizard::class)
            ->call('selectSpecialization', 'cardiology')
            ->call('selectService', $this->service->id)
            ->call('selectDoctor', $this->doctor->id);

        $this->assertCount(1, $wizard->instance()->availableDates);
        $this->assertSame(
            ['09:00:00', '09:30:00', '14:00:00', '14:30:00'],
            $wizard->instance()->timeSlots->pluck('start_time')->all(),
        );
    }

    public function test_an_unused_schedule_can_be_corrected_and_deleted(): void
    {
        $this->create('09:00', '12:00');
        $schedule = Schedule::sole();

        Livewire::test(EditSchedule::class, ['record' => $schedule->id])
            ->fillForm(['end_time' => '10:00'])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame(2, TimeSlot::count());

        Livewire::test(ListSchedules::class)->callTableAction('delete', $schedule);
        $this->assertSame(0, Schedule::count());
        $this->assertSame(0, TimeSlot::count());
    }

    public function test_a_schedule_with_any_appointment_is_kept(): void
    {
        $slots = $this->createSlots();
        $this->createAppointment($slots->first(), AppointmentStatus::CANCELLED)->delete();
        $schedule = Schedule::sole();
        $this->actingAs($this->createStaff(Role::ADMIN));

        Livewire::test(EditSchedule::class, ['record' => $schedule->id])
            ->fillForm(['end_time' => '10:00'])
            ->call('save');
        Livewire::test(ListSchedules::class)->callTableAction('delete', $schedule);

        $this->assertSame('11:00:00', $schedule->fresh()->end_time);
        $this->assertSame($slots->count(), TimeSlot::count());
    }

    private function create(string $start, string $end, int $minutes = 30, ?int $doctorId = null)
    {
        return Livewire::actingAs($this->createStaff(Role::ADMIN))->test(CreateSchedule::class)
            ->fillForm([
                'doctor_id' => $doctorId ?? $this->doctor->id,
                'date' => '2026-03-11',
                'start_time' => $start,
                'end_time' => $end,
                'slot_duration_minutes' => $minutes,
            ])
            ->call('create');
    }
}
