<?php

namespace App\Filament\Resources\Schedules\Pages;

use App\Enums\Role;
use App\Filament\Resources\Schedules\ScheduleResource;
use App\Filament\Resources\Schedules\Concerns\PreventsOverlaps;
use App\Models\Schedule;
use Filament\Resources\Pages\CreateRecord;
use Override;

class CreateSchedule extends CreateRecord
{
    use PreventsOverlaps;

    protected static string $resource = ScheduleResource::class;

    protected ?bool $hasDatabaseTransactions = true;

    #[Override]
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $user = auth()->user();

        if ($user->role === Role::DOCTOR) {
            $data['doctor_id'] = $user->doctor->id;
        }

        $this->haltIfOverlapping(new Schedule($data));

        return $data;
    }

    #[Override]
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
