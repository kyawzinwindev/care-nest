<?php

namespace App\Livewire\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Component;

class ForgotPassword extends Component
{
    public string $email = '';

    public function sendLink(): void
    {
        $this->validate(['email' => 'required|email']);

        $key = 'password-reset:'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->addError('email', 'Too many requests. Please try again in a few minutes.');

            return;
        }

        RateLimiter::hit($key, 300);
        Password::sendResetLink(['email' => User::normalizeEmail($this->email)]);

        // The same reply either way, so this page cannot reveal who has an account.
        session()->flash('status', 'If that email has an account, a reset link is on its way.');
        $this->reset('email');
    }

    public function render()
    {
        return view('livewire.auth.forgot-password')
            ->layout('components.layouts.app', ['title' => 'Forgot your password?']);
    }
}
