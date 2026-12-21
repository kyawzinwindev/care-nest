<?php

namespace App\Livewire\Auth;

use App\Livewire\Concerns\ThrottlesLogins;
use Illuminate\Support\Facades\Auth;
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

        $this->attemptLogin($this->email, $this->password, 'email');

        if (Auth::user()->role !== \App\Enums\Role::PATIENT) {
            return $this->redirect('/admin');
        }

        return $this->redirectIntended('/');
    }

    public function render()
    {
        return view('livewire.auth.login')
            ->layout('components.layouts.app');
    }
}
