<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\Actions\DeleteUserAction;
use App\Enums\Role;
use App\Filament\Resources\Users\UserResource;
use Filament\Resources\Pages\EditRecord;
use Override;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteUserAction::make(),
        ];
    }

    protected function afterSave(): void
    {
        if ($this->getRecord()->wasChanged('email') && $this->getRecord()->role === Role::PATIENT) {
            $this->getRecord()->sendEmailVerificationNotification();
        }
    }

    #[Override]
    protected function getRedirectUrl(): ?string
    {
        return $this->getResource()::getUrl('index');
    }
}
