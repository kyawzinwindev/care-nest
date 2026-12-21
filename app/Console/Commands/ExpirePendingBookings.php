<?php

namespace App\Console\Commands;

use App\Enums\AppointmentStatus;
use App\Exceptions\InvalidAppointmentTransition;
use App\Models\Appointment;
use App\Services\AppointmentCancellationService;
use Illuminate\Console\Command;

class ExpirePendingBookings extends Command
{
    protected $signature = 'bookings:expire-pending';

    protected $description = 'Cancel bookings the clinic has not reviewed within the configured time';

    public function handle(AppointmentCancellationService $cancellation): int
    {
        $hours = config('clinic.booking.pending_expiry_hours');

        if ($hours < 1) {
            $this->info('Automatic expiry is turned off.');

            return self::SUCCESS;
        }

        $expired = 0;

        Appointment::where('status', AppointmentStatus::PENDING)
            ->where('created_at', '<=', now()->subHours($hours))
            ->eachById(function (Appointment $appointment) use ($cancellation, &$expired) {
                try {
                    $cancellation->cancelAsSystem($appointment);
                    $expired++;
                } catch (InvalidAppointmentTransition) {
                    // Staff reviewed it in the meantime.
                }
            });

        $this->info("Expired {$expired} booking(s).");

        return self::SUCCESS;
    }
}
