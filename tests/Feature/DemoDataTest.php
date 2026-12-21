<?php

namespace Tests\Feature;

use App\Enums\AppointmentStatus;
use App\Enums\PaymentMethod;
use App\Models\Appointment;
use App\Models\Blog;
use App\Models\Doctor;
use App\Models\Payment;
use App\Models\User;
use App\Services\DoctorAvailability;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class DemoDataTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith(['2026-03-10 09:00'])] // Tuesday
    #[TestWith(['2026-03-14 20:00'])] // Saturday
    #[TestWith(['2027-01-01 00:30'])] // Friday, new year
    public function test_demo_data_is_believable_on_any_day(string $now): void
    {
        $this->travelTo(now()->parse($now, config('clinic.timezone')));
        Storage::fake(Payment::RECEIPT_DISK);

        $this->seed(DatabaseSeeder::class);

        foreach (Doctor::all() as $doctor) {
            $this->assertNotNull(app(DoctorAvailability::class)->nextSlot($doctor->id), $doctor->display_name);
        }

        foreach (Appointment::with(['time_slot.schedule', 'service', 'doctor.services', 'payment'])->get() as $appointment) {
            $this->assertSame($appointment->doctor_id, $appointment->time_slot->schedule->doctor_id);
            $this->assertTrue($appointment->doctor->services->contains($appointment->service));

            if ($appointment->status === AppointmentStatus::FINISHED) {
                $this->assertTrue($appointment->time_slot->startsAt()->isPast());
            }

            if ($appointment->payment->method !== PaymentMethod::CASH) {
                Storage::disk(Payment::RECEIPT_DISK)->assertExists($appointment->payment->screenshot);
            }
        }

        $this->assertSame(2, Appointment::today()->count());
        $this->assertSame(0, User::whereNull('email_verified_at')->count());
        $this->assertSame(0, User::where('name', 'like', '%Doe%')->count());
        $this->assertSame(3, Blog::whereIn('user_id', Doctor::pluck('user_id'))->count());
    }
}
