<?php

namespace App\Filament\Resources\Schedules\Concerns;

use App\Models\Doctor;
use App\Models\Schedule;
use Filament\Notifications\Notification;
use Filament\Support\Exceptions\Halt;

trait ChecksSchedule
{
    protected function haltIfUnusable(Schedule $schedule): void
    {
        // The page transaction holds this lock until the schedule is saved, so two people
        // cannot add overlapping hours for one doctor at the same moment.
        Doctor::whereKey($schedule->doctor_id)->lockForUpdate()->first();

        if (! $problem = $schedule->problem()) {
            return;
        }

        Notification::make()
            ->title('Schedule not saved')
            ->body($problem)
            ->danger()
            ->send();

        throw (new Halt)->rollBackDatabaseTransaction();
    }
}
