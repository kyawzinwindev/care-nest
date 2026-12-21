<?php

namespace App\Filament\Resources\ClinicClosures\Pages;

use Filament\Actions\Action;
use App\Filament\Resources\ClinicClosures\ClinicClosureResource;
use App\Models\ClinicClosure;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;

class ManageClinicClosures extends ManageRecords
{
    protected static string $resource = ClinicClosureResource::class;

    protected static ?string $title = 'Holidays and leave';

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->after(fn (ClinicClosure $record) => self::warnAboutAppointments($record)),
        ];
    }

    public static function warnAboutAppointments(ClinicClosure $closure): void
    {
        $count = $closure->affectedAppointments()->count();

        if ($count > 0) {
            Notification::make()
                ->title("{$count} appointment(s) are already booked on these days")
                ->body('They have not been changed. Please reschedule or cancel them.')
                ->warning()
                ->persistent()
                ->actions([
                    Action::make('view')->label('Show them')->button()->url(ClinicClosureResource::affectedUrl($closure)),
                ])
                ->send();
        }
    }
}
