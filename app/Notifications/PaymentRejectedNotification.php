<?php

namespace App\Notifications;

use App\Models\Appointment;
use App\Channels\CustomDatabaseChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Notifications\Notification;

class PaymentRejectedNotification extends Notification implements ShouldQueueAfterCommit
{
    use Queueable;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [60, 300];

    /**
     * Create a new notification instance.
     */
    public function __construct(public Appointment $appointment)
    {
    }

    /**
     * Get the notification's delivery channels.
     */
    public function via(object $notifiable): array
    {
        return [CustomDatabaseChannel::class];
    }

    /**
     * Get the custom database representation of the notification.
     */
    public function toCustomDatabase(object $notifiable): array
    {
        $date = \Carbon\Carbon::parse($this->appointment->time_slot->schedule->date)->format('M d, Y');
        $time = substr($this->appointment->time_slot->start_time, 0, 5);

        return [
            'appointment_id' => $this->appointment->id,
            'title' => 'Payment Rejected',
            'message' => sprintf(
                'Your payment for the appointment with %s on %s at %s was rejected. You need to re-book your appointment slot.',
                $this->appointment->doctor->display_name,
                $date,
                $time
            ),
        ];
    }
}
