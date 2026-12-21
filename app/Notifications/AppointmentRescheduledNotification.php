<?php

namespace App\Notifications;

use App\Channels\CustomDatabaseChannel;
use App\Models\Appointment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AppointmentRescheduledNotification extends Notification implements ShouldQueueAfterCommit
{
    use Queueable;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [60, 300];

    /**
     * Create a new notification instance.
     */
    public function __construct(public Appointment $appointment, public string $previousTime) {}

    /**
     * Get the notification's delivery channels.
     */
    public function via(object $notifiable): array
    {
        return ['mail', CustomDatabaseChannel::class];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('CareNest: Appointment Rescheduled')
            ->markdown('emails.appointment_rescheduled', [
                'appointment' => $this->appointment,
                'previousTime' => $this->previousTime,
            ]);
    }

    /**
     * Get the custom database representation of the notification.
     */
    public function toCustomDatabase(object $notifiable): array
    {
        return [
            'appointment_id' => $this->appointment->id,
            'title' => 'Appointment Rescheduled',
            'message' => sprintf(
                'Your appointment for %s with Dr. %s has moved from %s to %s.',
                $this->appointment->service->name,
                $this->appointment->doctor->user->name,
                $this->previousTime,
                $this->appointment->time_slot->startsAt()->format('M d, Y \a\t H:i'),
            ),
        ];
    }
}
