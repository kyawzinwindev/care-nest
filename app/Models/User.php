<?php

namespace App\Models;

use App\Enums\AppointmentStatus;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Str;
use App\Enums\Role;
use App\Policies\UserPolicy;
use Database\Factories\UserFactory;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthentication;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthenticationRecovery;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Auth;
use Override;
use SensitiveParameter;

#[Fillable(['name', 'email', 'password', 'role'])]
#[Hidden(['password', 'remember_token', 'app_authentication_secret', 'app_authentication_recovery_codes'])]
class User extends Authenticatable implements FilamentUser, HasAppAuthentication, HasAppAuthenticationRecovery, MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
            'app_authentication_secret' => 'encrypted',
            'app_authentication_recovery_codes' => 'encrypted:array',
        ];
    }

    /**
     * Emails are stored in lower case, so one address cannot belong to two accounts.
     */
    protected function email(): Attribute
    {
        return Attribute::set(fn (string $value) => self::normalizeEmail($value));
    }

    public static function normalizeEmail(string $email): string
    {
        return Str::lower(trim($email));
    }

    #[Override]
    protected static function booted(): void
    {
        // Whoever changes an address, the new one still has to be confirmed.
        static::updating(function (self $user) {
            if ($user->isDirty('email') && ! $user->isDirty('email_verified_at')) {
                $user->email_verified_at = null;
            }
        });
    }

    #[Override]
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->role !== Role::PATIENT;
    }

    /**
     * A mail outage must not turn a completed registration into an error.
     * The patient can request another link later.
     */
    #[Override]
    public function sendEmailVerificationNotification(): void
    {
        rescue(fn () => parent::sendEmailVerificationNotification());
    }

    /**
     * A mail outage must not reveal who has an account, or end in an error page.
     */
    #[Override]
    public function sendPasswordResetNotification(#[SensitiveParameter] $token): void
    {
        rescue(fn () => parent::sendPasswordResetNotification($token));
    }

    public function getAppAuthenticationSecret(): ?string
    {
        return $this->app_authentication_secret;
    }

    public function saveAppAuthenticationSecret(#[SensitiveParameter] ?string $secret): void
    {
        $this->forceFill(['app_authentication_secret' => $secret])->save();
    }

    public function getAppAuthenticationHolderName(): string
    {
        return $this->email;
    }

    /**
     * @return ?array<string>
     */
    public function getAppAuthenticationRecoveryCodes(): ?array
    {
        return $this->app_authentication_recovery_codes;
    }

    /**
     * @param  ?array<string>  $codes
     */
    public function saveAppAuthenticationRecoveryCodes(#[SensitiveParameter] ?array $codes): void
    {
        $this->forceFill(['app_authentication_recovery_codes' => $codes])->save();
    }

    /**
     * Why this person cannot change to another role, or null when they can.
     */
    public function roleChangeProblem(): ?string
    {
        $open = $this->doctor?->appointments()->whereIn('status', AppointmentStatus::open())->count();

        return $open
            ? "This doctor still has {$open} open appointment(s). Finish or cancel them first."
            : null;
    }

    /**
     * Why this account must be kept, or null when it can be deleted.
     */
    public function deletionProblem(): ?string
    {
        return match (true) {
            (bool) $this->patient?->appointment()->withTrashed()->exists() => 'This patient has appointments, and their medical and payment records must be kept.',
            (bool) $this->doctor?->appointments()->withTrashed()->exists() => 'This doctor has appointments, and those medical records must be kept.',
            (bool) $this->doctor?->schedule()->exists() => 'This doctor still has schedules. Delete those first.',
            default => null,
        };
    }

    public function isRoot(): bool
    {
        return $this->role === Role::ROOT;
    }

    public function doctor(): HasOne
    {
        return $this->hasOne(Doctor::class);
    }

    public function patient(): HasOne
    {
        return $this->hasOne(Patient::class);
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }
}
