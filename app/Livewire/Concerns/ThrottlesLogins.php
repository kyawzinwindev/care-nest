<?php

namespace App\Livewire\Concerns;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

trait ThrottlesLogins
{
    /**
     * Limit sign-ups from one address, because each try can reveal whether an email has an account.
     *
     * @throws ValidationException
     */
    protected function throttleRegistration(string $field): void
    {
        $key = 'register:'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, 20)) {
            throw ValidationException::withMessages([
                $field => 'Too many attempts. Please try again in a few minutes.',
            ]);
        }

        RateLimiter::hit($key, 600);
    }

    /**
     * Attempt a patient login, reporting failures against the given form field.
     *
     * Staff are sent to the panel's own login, because only that one asks for their second factor.
     *
     * @return bool whether a patient is now signed in
     *
     * @throws ValidationException
     */
    protected function attemptLogin(string $email, string $password, string $field): bool
    {
        $email = User::normalizeEmail($email);

        // Per account and address, plus a looser limit for one address trying many accounts.
        $limits = [
            'login:'.Str::transliterate($email).'|'.request()->ip() => 5,
            'login-ip:'.request()->ip() => 30,
        ];

        foreach ($limits as $key => $maxAttempts) {
            if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
                throw ValidationException::withMessages([
                    $field => 'Too many login attempts. Please try again in '.RateLimiter::availableIn($key).' seconds.',
                ]);
            }
        }

        $isStaff = false;
        $signedIn = Auth::attemptWhen(
            ['email' => $email, 'password' => $password],
            function (User $user) use (&$isStaff) {
                $isStaff = $user->role !== Role::PATIENT;

                return ! $isStaff;
            },
        );

        if ($isStaff) {
            $this->redirect('/admin/login');

            return false;
        }

        if (! $signedIn) {
            foreach (array_keys($limits) as $key) {
                RateLimiter::hit($key, 60);
            }

            throw ValidationException::withMessages([
                $field => 'These credentials do not match our records.',
            ]);
        }

        RateLimiter::clear(array_key_first($limits));
        session()->regenerate();

        return true;
    }
}
