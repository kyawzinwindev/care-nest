<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Service;
use App\Models\Schedule;
use App\Models\TimeSlot;
use App\Models\Appointment;
use App\Models\Payment;
use App\Enums\Role;
use App\Enums\Specialization;
use App\Enums\TimeSlotStatus;
use App\Enums\AppointmentStatus;
use App\Enums\PaymentStatus;
use App\Enums\PaymentMethod;
use App\Support\DemoMode;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // This is demo data with a well-known password. Use clinic:create-root in production.
        if (app()->isProduction() && ! DemoMode::active()) {
            throw new \RuntimeException('The demo seeder must not run in production. Use: php artisan clinic:create-root');
        }

        // 1. Root User
        User::create([
            'name' => 'Root User',
            'email' => 'root@carenest.com',
            'password' => Hash::make('password'),
            'role' => Role::ROOT,
        ]);

        // 2. Admin User
        User::create([
            'name' => 'Admin User',
            'email' => 'admin@carenest.com',
            'password' => Hash::make('password'),
            'role' => Role::ADMIN,
        ]);

        // 3. Create Services (10 Services distributed across various specializations)
        $servicesData = [
            [
                'name' => 'General Consultation',
                'description' => 'Routine general medical checkup, history taking, and prescription guidance.',
                'price' => 800.00,
                'specialization' => Specialization::GENERAL_MEDICINE,
            ],
            [
                'name' => 'Comprehensive Annual Checkup',
                'description' => 'Thorough medical assessment, vital signs screening, and blood report analysis.',
                'price' => 3500.00,
                'specialization' => Specialization::GENERAL_MEDICINE,
            ],
            [
                'name' => 'Electrocardiogram (ECG) Evaluation',
                'description' => 'Advanced heart activity monitoring and specialized cardiological feedback.',
                'price' => 1800.00,
                'specialization' => Specialization::CARDIOLOGY,
            ],
            [
                'name' => 'Pediatric Well-Child Exam',
                'description' => 'Physical growth assessment, milestones tracking, and general health review for children.',
                'price' => 1200.00,
                'specialization' => Specialization::PEDIATRICS,
            ],
            [
                'name' => 'Acne & Skin Lesion Consultation',
                'description' => 'Specialized dermatology consultation focusing on skincare, acne treatment, and diagnostic patches.',
                'price' => 1500.00,
                'specialization' => Specialization::DERMATOLOGY,
            ],
            [
                'name' => 'Neurological Reflex & EEG Review',
                'description' => 'Comprehensive assessment of neurological systems, sensory testing, and electroencephalogram readings.',
                'price' => 4500.00,
                'specialization' => Specialization::NEUROLOGY,
            ],
            [
                'name' => 'Joint Pain & Orthopedic Exam',
                'description' => 'Evaluation of muscle pain, bone fractures, joints alignment, and physical mobility tests.',
                'price' => 1500.00,
                'specialization' => Specialization::ORTHOPEDICS,
            ],
            [
                'name' => 'Routine Eye & Vision Test',
                'description' => 'Ophthalmological screening including visual acuity tests and eyeglasses check.',
                'price' => 900.00,
                'specialization' => Specialization::OPHTHALMOLOGY,
            ],
            [
                'name' => 'Prenatal Wellness Consultation',
                'description' => 'Clinical gynecological checkup monitoring pregnancy progression, ultrasound readings, and fetal vitals.',
                'price' => 2200.00,
                'specialization' => Specialization::GYNECOLOGY,
            ],
            [
                'name' => 'Pediatric Vaccination Consultation',
                'description' => 'Consultation mapping child immunizations and minor health follow-ups.',
                'price' => 900.00,
                'specialization' => Specialization::PEDIATRICS,
            ],
        ];

        $services = [];
        foreach ($servicesData as $data) {
            $services[] = Service::create($data);
        }

        // 4. Create 10 Doctors and Link to matching Services
        $doctorsData = [
            ['name' => 'Dr. Jane Smith', 'email' => 'doctor.smith@carenest.com', 'spec' => Specialization::CARDIOLOGY],
            ['name' => 'Dr. Daniel Reed', 'email' => 'doctor.reed@carenest.com', 'spec' => Specialization::PEDIATRICS],
            ['name' => 'Dr. Alice Johnson', 'email' => 'doctor.johnson@carenest.com', 'spec' => Specialization::DERMATOLOGY],
            ['name' => 'Dr. Sarah Brown', 'email' => 'doctor.brown@carenest.com', 'spec' => Specialization::GENERAL_MEDICINE],
            ['name' => 'Dr. Robert Davis', 'email' => 'doctor.davis@carenest.com', 'spec' => Specialization::NEUROLOGY],
            ['name' => 'Dr. Emily Wilson', 'email' => 'doctor.wilson@carenest.com', 'spec' => Specialization::ORTHOPEDICS],
            ['name' => 'Dr. Michael Taylor', 'email' => 'doctor.taylor@carenest.com', 'spec' => Specialization::GYNECOLOGY],
            ['name' => 'Dr. William Thomas', 'email' => 'doctor.thomas@carenest.com', 'spec' => Specialization::OPHTHALMOLOGY],
            ['name' => 'Dr. Jessica White', 'email' => 'doctor.white@carenest.com', 'spec' => Specialization::GENERAL_MEDICINE],
            ['name' => 'Dr. David Martin', 'email' => 'doctor.martin@carenest.com', 'spec' => Specialization::PEDIATRICS],
        ];

        $doctors = [];
        foreach ($doctorsData as $index => $doc) {
            $user = User::create([
                'name' => $doc['name'],
                'email' => $doc['email'],
                'password' => Hash::make('password'),
                'role' => Role::DOCTOR,
            ]);

            $doctor = $user->doctor()->create([
                'specialization' => $doc['spec'],
            ]);

            // Link services with doctor's specialization
            $matchedServices = collect($services)->filter(fn($s) => $s->specialization === $doc['spec']);
            foreach ($matchedServices as $service) {
                $doctor->services()->attach($service);
            }

            $doctors[] = $doctor;
        }

        // 5. Create 12 Patients
        $patientsData = [
            ['name' => 'Mark Wilson', 'email' => 'patient.wilson@carenest.com', 'w' => 78.5, 'h' => 182.0, 'dob' => '1991-04-10'],
            ['name' => 'Emily Davis', 'email' => 'patient.davis@carenest.com', 'w' => 58.0, 'h' => 164.0, 'dob' => '1994-08-15'],
            ['name' => 'Michael Miller', 'email' => 'patient.miller@carenest.com', 'w' => 82.5, 'h' => 178.5, 'dob' => '1987-12-05'],
            ['name' => 'Sarah Jenkins', 'email' => 'patient.jenkins@carenest.com', 'w' => 64.0, 'h' => 170.0, 'dob' => '1995-10-22'],
            ['name' => 'David Clark', 'email' => 'patient.clark@carenest.com', 'w' => 91.2, 'h' => 185.0, 'dob' => '1989-02-14'],
            ['name' => 'Jessica Lewis', 'email' => 'patient.lewis@carenest.com', 'w' => 54.5, 'h' => 160.0, 'dob' => '1993-11-30'],
            ['name' => 'Daniel Hall', 'email' => 'patient.hall@carenest.com', 'w' => 88.0, 'h' => 180.0, 'dob' => '1985-05-18'],
            ['name' => 'Taylor Allen', 'email' => 'patient.allen@carenest.com', 'w' => 70.0, 'h' => 174.0, 'dob' => '1992-07-09'],
            ['name' => 'Ashley Young', 'email' => 'patient.young@carenest.com', 'w' => 61.5, 'h' => 167.5, 'dob' => '1996-03-27'],
            ['name' => 'James King', 'email' => 'patient.king@carenest.com', 'w' => 76.8, 'h' => 176.0, 'dob' => '1990-09-03'],
            ['name' => 'Linda Wright', 'email' => 'patient.wright@carenest.com', 'w' => 55.0, 'h' => 162.0, 'dob' => '1988-12-12'],
            ['name' => 'Patricia Hill', 'email' => 'patient.hill@carenest.com', 'w' => 68.2, 'h' => 169.0, 'dob' => '1991-01-25'],
        ];

        $patients = [];
        foreach ($patientsData as $pat) {
            $user = User::create([
                'name' => $pat['name'],
                'email' => $pat['email'],
                'password' => Hash::make('password'),
                'role' => Role::PATIENT,
            ]);

            $patients[] = $user->patient()->create([
                'weight' => $pat['w'],
                'height' => $pat['h'],
                'dob' => $pat['dob'],
            ]);
        }

        // Everyone's address is confirmed, so reviewers can open medical records.
        User::query()->update(['email_verified_at' => now()]);

        // 6. Each doctor works about half the weekdays, from last week until five weeks ahead.
        $today = now(config('clinic.timezone'))->startOfDay();
        $schedules = [];

        foreach ($doctors as $index => $doctor) {
            for ($day = -7; $day <= 35; $day++) {
                $date = $today->copy()->addDays($day);

                // The first two doctors always work today, so the dashboard has something to show.
                $worksToday = $day === 0 && $index < 2;

                if (! $worksToday && ($date->isWeekend() || ($date->dayOfYear + $index) % 2 === 0)) {
                    continue;
                }

                $schedules[$index][] = Schedule::create([
                    'doctor_id' => $doctor->id,
                    'date' => $date->format('Y-m-d'),
                    'start_time' => $index % 2 ? '13:00:00' : '09:00:00',
                    'end_time' => $index % 2 ? '16:00:00' : '12:00:00',
                    'slot_duration_minutes' => 30,
                ]);
            }
        }

        // One visit time per schedule is blocked, as on a normal day.
        foreach (collect($schedules)->flatten() as $schedule) {
            $schedule->time_slots()->orderBy('start_time')->skip(2)->first()?->update(['status' => TimeSlotStatus::UNAVAILABLE]);
        }

        // 7. [patient, doctor, when, nth working day, nth time, status, method, payment status, notes]
        $appointments = [
            [0, 3, 'past', 0, 0, AppointmentStatus::FINISHED, PaymentMethod::BANK_TRANSFER, PaymentStatus::PAID, 'Mild fever for two days. Rest and drink plenty of water. Paracetamol 500 mg every 6 hours if needed, up to 4 times a day.'],
            [5, 5, 'past', 0, 1, AppointmentStatus::FINISHED, PaymentMethod::CASH, PaymentStatus::PAID, 'Right knee pain after running. No swelling. Avoid running for two weeks and start the stretching plan given today.'],
            [11, 1, 'today', 0, 5, AppointmentStatus::CONFIRMED, PaymentMethod::QR, PaymentStatus::PAID, null],
            [7, 0, 'today', 0, 4, AppointmentStatus::CONFIRMED, PaymentMethod::BANK_TRANSFER, PaymentStatus::PAID, null],
            [0, 0, 'future', 1, 0, AppointmentStatus::CONFIRMED, PaymentMethod::QR, PaymentStatus::PAID, null],
            [1, 0, 'future', 0, 3, AppointmentStatus::CONFIRMED, PaymentMethod::QR, PaymentStatus::PAID, null],
            [8, 8, 'future', 0, 0, AppointmentStatus::CONFIRMED, PaymentMethod::BANK_TRANSFER, PaymentStatus::PAID, null],
            [10, 2, 'future', 1, 1, AppointmentStatus::CONFIRMED, PaymentMethod::QR, PaymentStatus::PAID, null],
            [0, 7, 'future', 2, 1, AppointmentStatus::PENDING, PaymentMethod::QR, PaymentStatus::PENDING, null],
            [2, 2, 'future', 0, 0, AppointmentStatus::PENDING, PaymentMethod::QR, PaymentStatus::PENDING, null],
            [4, 4, 'future', 0, 1, AppointmentStatus::PENDING, PaymentMethod::BANK_TRANSFER, PaymentStatus::PENDING, null],
            [6, 6, 'future', 1, 0, AppointmentStatus::PENDING, PaymentMethod::QR, PaymentStatus::PENDING, null],
            [9, 9, 'future', 1, 3, AppointmentStatus::PENDING, PaymentMethod::QR, PaymentStatus::PENDING, null],
            [3, 1, 'future', 0, 0, AppointmentStatus::CANCELLED, PaymentMethod::QR, PaymentStatus::REFUND_DUE, null],
        ];

        foreach ($appointments as [$patient, $doctor, $when, $dayNumber, $slotNumber, $status, $method, $paymentStatus, $notes]) {
            $schedule = collect($schedules[$doctor])
                ->filter(fn (Schedule $schedule) => match ($when) {
                    'past' => $schedule->date->format('Y-m-d') < $today->format('Y-m-d'),
                    'today' => $schedule->date->format('Y-m-d') === $today->format('Y-m-d'),
                    default => $schedule->date->format('Y-m-d') > $today->format('Y-m-d'),
                })
                ->values()
                ->get($dayNumber);
            $slot = $schedule->time_slots()->orderBy('start_time')->skip($slotNumber)->first();
            $service = $doctors[$doctor]->services()->first();

            $appointment = Appointment::create([
                'patient_id' => $patients[$patient]->id,
                'doctor_id' => $doctors[$doctor]->id,
                'service_id' => $service->id,
                'time_slot_id' => $slot->id,
                'status' => $status,
                'prescription' => $notes,
            ]);

            if ($status !== AppointmentStatus::CANCELLED) {
                $slot->update(['status' => TimeSlotStatus::BOOKED]);
            }

            Payment::create([
                'appointment_id' => $appointment->id,
                'amount' => $service->price,
                'method' => $method,
                'status' => $paymentStatus,
                'screenshot' => $method === PaymentMethod::CASH ? null : $this->sampleReceipt($appointment->id),
                'paid_at' => $paymentStatus === PaymentStatus::PENDING ? null : now()->subDay(),
            ]);
        }

        // 13. Create sample blogs
        $blogs = [
            [
                'title' => '10 Tips for Maintaining Cardiovascular Health',
                'slug' => '10-tips-for-maintaining-cardiovascular-health',
                'description' => '<p>Your heart is the engine of your body. Keeping it healthy is vital for long-term wellness. Here are ten actionable tips to optimize your heart health:</p><ul><li><strong>Exercise regularly:</strong> Aim for at least 150 minutes of moderate-intensity aerobic exercise per week.</li><li><strong>Eat a balanced diet:</strong> Prioritize whole grains, leafy greens, healthy fats, and lean proteins.</li><li><strong>Monitor blood pressure:</strong> Get regular checkups to track and manage your numbers.</li><li><strong>Limit alcohol and quit smoking:</strong> Both have direct adverse effects on cardiac muscle.</li></ul>',
                'image' => null,
                'user_id' => $doctors[0]->user_id
            ],
            [
                'title' => 'Understanding Pediatric Growth Charts',
                'slug' => 'understanding-pediatric-growth-charts',
                'description' => '<p>As a parent, tracking your child\'s development can be overwhelming. Growth charts are essential tools that pediatricians use to ensure your child is developing properly. They measure weight, height, and head circumference over time.</p><blockquote>Growth charts are not test scores; there is no "correct" percentile. Consistent growth along a child\'s own growth curve is the key indicator of health.</blockquote>',
                'image' => null,
                'user_id' => $doctors[1]->user_id
            ],
            [
                'title' => 'The Ultimate Guide to Modern Skincare Routines',
                'slug' => 'the-ultimate-guide-to-modern-skincare-routines',
                'description' => '<p>Dermatology highlights that healthy skin starts with understanding your skin type. Whether your skin is dry, oily, sensitive, or combination, a consistent daily routine is vital.</p><h2>The Core Routine:</h2><ol><li><strong>Cleansing:</strong> Wash away dirt and oil morning and night.</li><li><strong>Hydration:</strong> Moisturize to lock in hydration and support the skin barrier.</li><li><strong>Protection:</strong> Apply broad-spectrum SPF 30+ sunscreen daily, even on cloudy days.</li></ol>',
                'image' => null,
                'user_id' => $doctors[2]->user_id
            ]
        ];

        foreach ($blogs as $blogData) {
            \App\Models\Blog::create($blogData);
        }
    }

    private function sampleReceipt(int $number): string
    {
        $path = "payments/demo-{$number}.png";
        Storage::disk(Payment::RECEIPT_DISK)->put($path, file_get_contents(resource_path('demo/sample-receipt.png')));

        return $path;
    }
}
