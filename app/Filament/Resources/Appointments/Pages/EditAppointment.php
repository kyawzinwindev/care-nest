<?php

namespace App\Filament\Resources\Appointments\Pages;

use App\Enums\AppointmentStatus;
use App\Exceptions\InvalidAppointmentTransition;
use App\Services\AppointmentCancellationService;
use App\Services\AppointmentTransitionService;
use Filament\Notifications\Notification;
use Filament\Support\Exceptions\Halt;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use App\Filament\Resources\Appointments\AppointmentResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Override;

class EditAppointment extends EditRecord
{
    protected static string $resource = AppointmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    #[Override]
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $status = $data['status'] ?? $record->status;
        $status = $status instanceof AppointmentStatus ? $status : AppointmentStatus::from($status);
        unset($data['status']);

        try {
            DB::transaction(function () use ($record, $data, $status) {
                if ($status === $record->status) {
                    $record->update($data);
                } elseif ($status === AppointmentStatus::CANCELLED) {
                    $record->update($data);
                    app(AppointmentCancellationService::class)->cancel($record);
                } else {
                    app(AppointmentTransitionService::class)->transition($record, $status, $data);
                }
            });
        } catch (InvalidAppointmentTransition $e) {
            Notification::make()
                ->title('Appointment not updated')
                ->body($e->getMessage())
                ->danger()
                ->send();

            throw (new Halt())->rollBackDatabaseTransaction();
        }

        return $record;
    }

    #[Override]
    protected function getRedirectUrl(): ?string
    {
        return $this->getResource()::getUrl('index');
    }
}
