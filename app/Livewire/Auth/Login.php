<?php

namespace App\Livewire\Auth;

use App\Livewire\Concerns\ThrottlesLogins;
use Livewire\Component;

class Login extends Component
{
    use ThrottlesLogins;

    public string $email = '';
    public string $password = '';

    protected array $rules = [
        'email' => 'required|email',
        'password' => 'required|min:6',
    ];

    public function login()
    {
        $this->validate();

        if (! $this->attemptLogin($this->email, $this->password, 'email')) {
            return;
        }

        return $this->redirectIntended('/');
    }

    public function render()
    {
        return view('livewire.auth.login')
            ->layout('components.layouts.app', ['title' => 'Sign in']);
    }
}
