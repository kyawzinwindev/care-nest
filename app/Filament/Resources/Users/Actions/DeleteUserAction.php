<?php

namespace App\Filament\Resources\Users\Actions;

use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;

/**
 * Shared by the users list and the edit page, so both explain why someone cannot be deleted.
 */
class DeleteUserAction
{
    public static function make(): DeleteAction
    {
        return DeleteAction::make()
            ->modalDescription('This cannot be undone. Articles they wrote stay on the website.')
            ->before(function (DeleteAction $action, User $record) {
                if ($problem = $record->deletionProblem()) {
                    Notification::make()->title('Cannot delete user')->body($problem)->danger()->send();

                    $action->cancel();
                }
            })
            ->using(fn (User $record) => DB::transaction(function () use ($record) {
                $record->patient?->delete();
                $record->doctor?->services()->detach();
                $record->doctor?->delete();

                return $record->delete();
            }));
    }
}
