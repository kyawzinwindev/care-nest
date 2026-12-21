<?php

namespace App\Filament\Resources\Schedules\Concerns;

use App\Models\Schedule;
use Filament\Notifications\Notification;
use Filament\Support\Exceptions\Halt;

trait PreventsOverlaps
{
    protected function haltIfOverlapping(Schedule $schedule): void
    {
        if (! $schedule->overlapsAnother()) {
            return;
        }

        Notification::make()
            ->title('Schedule overlaps another')
            ->body('This doctor already has a schedule during these hours.')
            ->danger()
            ->send();

        throw (new Halt)->rollBackDatabaseTransaction();
    }
}
