<?php

namespace App\Livewire\Concerns;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

trait ThrottlesLogins
{
    /**
     * Attempt a login, reporting failures against the given form field.
     *
     * @throws ValidationException
     */
    protected function attemptLogin(string $email, string $password, string $field): void
    {
        // Per account and address, plus a looser limit for one address trying many accounts.
        $limits = [
            'login:'.Str::transliterate(Str::lower($email)).'|'.request()->ip() => 5,
            'login-ip:'.request()->ip() => 30,
        ];

        foreach ($limits as $key => $maxAttempts) {
            if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
                throw ValidationException::withMessages([
                    $field => 'Too many login attempts. Please try again in '.RateLimiter::availableIn($key).' seconds.',
                ]);
            }
        }

        if (! Auth::attempt(['email' => $email, 'password' => $password])) {
            foreach (array_keys($limits) as $key) {
                RateLimiter::hit($key, 60);
            }

            throw ValidationException::withMessages([
                $field => 'These credentials do not match our records.',
            ]);
        }

        RateLimiter::clear(array_key_first($limits));
        session()->regenerate();
    }
}
