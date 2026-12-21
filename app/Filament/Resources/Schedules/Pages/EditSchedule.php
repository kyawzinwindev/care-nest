<?php

namespace App\Filament\Resources\Schedules\Pages;

use App\Filament\Resources\Schedules\ScheduleResource;
use App\Filament\Resources\Schedules\Concerns\PreventsOverlaps;
use Filament\Notifications\Notification;
use Filament\Support\Exceptions\Halt;
use Filament\Resources\Pages\EditRecord;
use Override;

class EditSchedule extends EditRecord
{
    use PreventsOverlaps;

    protected static string $resource = ScheduleResource::class;

    protected ?bool $hasDatabaseTransactions = true;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if ($this->getRecord()->hasAppointments()) {
            Notification::make()
                ->title('Schedule cannot be updated')
                ->body('It has appointments, including past or cancelled ones. Mark individual slots as unavailable instead.')
                ->danger()
                ->send();

            throw (new Halt)->rollBackDatabaseTransaction();
        }

        $this->haltIfOverlapping((clone $this->getRecord())->fill($data));

        return $data;
    }

    #[Override]
    protected function getRedirectUrl(): ?string
    {
        return $this->getResource()::getUrl('index');
    }
}
