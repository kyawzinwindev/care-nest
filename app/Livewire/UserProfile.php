<?php

namespace App\Livewire;

use App\Models\User;
use App\Models\Patient;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Livewire\Component;
use Carbon\Carbon;

class UserProfile extends Component
{
    // Profile Fields
    public string $name = '';
    public string $email = '';
    public string $emailPassword = '';
    public string $dob = '';
    public string $weight = '';
    public string $height = '';

    // Security Fields
    public string $currentPassword = '';
    public string $newPassword = '';
    public string $confirmNewPassword = '';

    public function mount()
    {
        $user = Auth::user();
        $this->name = $user->name;
        $this->email = $user->email;

        $patient = $user->patient;
        if ($patient) {
            $this->dob = $patient->dob ? Carbon::parse($patient->dob)->format('Y-m-d') : '';
            $this->weight = $patient->weight ?? '';
            $this->height = $patient->height ?? '';
        }
    }

    public function updateProfile()
    {
        $user = Auth::user();
        $this->email = User::normalizeEmail($this->email);

        $this->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,' . $user->id,
            ...Patient::detailRules(),
        ]);

        $user->fill([
            'name' => $this->name,
            'email' => $this->email,
        ]);
        $emailChanged = $user->isDirty('email');

        // The email can reset the password, so an unattended screen must not be enough to change it.
        if ($emailChanged && ! Hash::check($this->emailPassword, $user->password)) {
            $this->addError('emailPassword', 'Enter your current password to change your email address.');

            return;
        }

        $this->reset('emailPassword');

        $user->save();

        if ($emailChanged) {
            $user->sendEmailVerificationNotification();
        }

        $patient = $user->patient;
        if (!$patient) {
            Patient::create([
                'user_id' => $user->id,
                'dob' => $this->dob,
                'weight' => $this->weight,
                'height' => $this->height,
            ]);
        } else {
            $patient->update([
                'dob' => $this->dob,
                'weight' => $this->weight,
                'height' => $this->height,
            ]);
        }

        session()->flash('profile_success', 'Your details have been saved.');
    }

    public function updatePassword()
    {
        $user = Auth::user();

        $this->validate([
            'currentPassword' => 'required',
            'newPassword' => 'required|min:8',
            'confirmNewPassword' => 'required|same:newPassword',
        ]);

        if (!Hash::check($this->currentPassword, $user->password)) {
            $this->addError('currentPassword', 'The current password does not match.');
            return;
        }

        // AuthenticateSession signs out every other session once the password changes.
        $user->forceFill([
            'password' => Hash::make($this->newPassword),
            'remember_token' => Str::random(60),
        ])->save();

        $this->currentPassword = '';
        $this->newPassword = '';
        $this->confirmNewPassword = '';

        session()->flash('password_success', 'Password updated successfully.');
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'dob' => 'date of birth',
            'currentPassword' => 'current password',
            'newPassword' => 'new password',
            'confirmNewPassword' => 'password confirmation',
        ];
    }

    public function render()
    {
        return view('livewire.user-profile')
            ->layout('components.layouts.app', ['title' => 'Profile and security']);
    }
}
