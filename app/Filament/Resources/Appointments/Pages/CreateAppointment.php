<?php

namespace App\Filament\Resources\Appointments\Pages;

use App\Enums\AppointmentStatus;
use App\Enums\Role;
use App\Enums\TimeSlotStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Filament\Resources\Appointments\AppointmentResource;
use App\Models\TimeSlot;
use App\Services\AppointmentConfirmationNotifier;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Exceptions\Halt;
use Override;

class CreateAppointment extends CreateRecord
{
    protected static string $resource = AppointmentResource::class;

    protected ?bool $hasDatabaseTransactions = true;

    protected array $paymentData = [];

    #[Override]
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $user = auth()->user();

        if ($user->role === Role::DOCTOR) {
            $data['doctor_id'] = $user->doctor->id;
        }

        $data['status'] = AppointmentStatus::CONFIRMED;

        // Extract payment information
        $this->paymentData = [
            'method' => $data['payment_method'] ?? null,
            'amount' => $data['payment_amount'] ?? null,
            'screenshot' => $data['payment_screenshot'] ?? null,
        ];

        // Remove payment fields from appointment data
        unset($data['payment_method'], $data['payment_amount'], $data['payment_screenshot']);

        return $data;
    }

    protected function beforeCreate(): void
    {
        $timeSlotId = $this->data['time_slot_id'] ?? null;

        if (! $timeSlotId) {
            return;
        }

        // The page transaction holds this lock until the appointment has been saved.
        $timeSlot = TimeSlot::whereKey($timeSlotId)->lockForUpdate()->first();

        // Staff may use a slot that has started, for example for a walk-in, but not on a closed day.
        if ($timeSlot?->status !== TimeSlotStatus::AVAILABLE || $timeSlot->schedule->isClosed()) {
            Notification::make()
                ->title('Time slot not available')
                ->body('This time slot was just booked, or the doctor is away. Please select a different time slot.')
                ->danger()
                ->persistent()
                ->send();

            throw (new Halt)->rollBackDatabaseTransaction();
        }
    }

    protected function afterCreate(): void
    {
        $this->record->time_slot->update([
            'status' => TimeSlotStatus::BOOKED
        ]);

        // Create the associated Payment record
        if ($this->paymentData['method'] && $this->paymentData['amount'] !== null) {
            \App\Models\Payment::create([
                'appointment_id' => $this->record->id,
                'amount' => $this->paymentData['amount'],
                'method' => PaymentMethod::from($this->paymentData['method']),
                'screenshot' => $this->paymentData['screenshot'],
                'status' => PaymentStatus::PAID,
                'paid_at' => now(),
            ]);
        }

        app(AppointmentConfirmationNotifier::class)->notify($this->record);
    }

    #[Override]
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
