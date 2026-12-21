<?php

namespace App\Filament\Auth;

use App\Models\User;
use Filament\Auth\Pages\Login as BaseLogin;
use Override;
use SensitiveParameter;

class Login extends BaseLogin
{
    /**
     * Emails are stored in lower case, so capitals typed here must not matter.
     */
    #[Override]
    protected function getCredentialsFromFormData(#[SensitiveParameter] array $data): array
    {
        return parent::getCredentialsFromFormData([
            ...$data,
            'email' => User::normalizeEmail($data['email']),
        ]);
    }
}
