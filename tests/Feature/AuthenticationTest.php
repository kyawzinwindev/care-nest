<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Livewire\Auth\ForgotPassword;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\Register;
use App\Livewire\Auth\ResetPassword;
use App\Livewire\BookingWizard\BookingWizard;
use App\Livewire\UserProfile;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Filament\Auth\Pages\Login as PanelLogin;
use Illuminate\Auth\Notifications\ResetPassword as ResetPasswordNotification;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Livewire\Livewire;
use PragmaRX\Google2FA\Google2FA;
use RuntimeException;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Booking is closed, sign-in included, until a payment method exists.
        config(['clinic.payment.promptpay_id' => '0801234567']);
    }

    public function test_repeated_failures_lock_out_even_the_right_password(): void
    {
        $user = User::factory()->create(['role' => Role::PATIENT]);

        foreach (range(1, 5) as $attempt) {
            $this->login($user, 'wrong-password')->assertHasErrors('email');
        }

        $this->login($user, 'password')->assertHasErrors('email')->assertSee('Too many login attempts');
        $this->assertGuest();

        $this->travel(61)->seconds();
        $this->login($user, 'password')->assertHasNoErrors();
        $this->assertAuthenticatedAs($user);
    }

    public function test_a_wrong_password_in_the_wizard_shows_an_error_and_is_throttled(): void
    {
        $user = User::factory()->create(['role' => Role::PATIENT]);
        $wizard = Livewire::test(BookingWizard::class)
            ->set('step', 4)
            ->set('isLogin', true)
            ->set('loginEmail', $user->email)
            ->set('loginPassword', 'wrong-password');

        foreach (range(1, 5) as $attempt) {
            $wizard->call('goToStep', 5)->assertHasErrors('loginEmail')->assertSet('step', 4);
        }

        $wizard->set('loginPassword', 'password')->call('goToStep', 5)->assertSee('Too many login attempts');
        $this->assertGuest();
    }

    public function test_signing_in_through_the_wizard_without_details_stays_on_the_details_step(): void
    {
        $user = User::factory()->create(['role' => Role::PATIENT]);

        Livewire::test(BookingWizard::class)
            ->set('step', 4)
            ->set('isLogin', true)
            ->set('loginEmail', $user->email)
            ->set('loginPassword', 'password')
            ->call('goToStep', 5)
            ->assertSet('step', 4)
            ->assertSet('loginPassword', '')
            ->assertRedirect('/booking');

        $this->assertAuthenticatedAs($user);
    }

    public function test_staff_signing_in_through_the_wizard_are_sent_to_the_panel(): void
    {
        $admin = User::factory()->create(['role' => Role::ADMIN]);

        Livewire::test(BookingWizard::class)
            ->set('step', 4)
            ->set('isLogin', true)
            ->set('loginEmail', $admin->email)
            ->set('loginPassword', 'password')
            ->call('goToStep', 5)
            ->assertRedirect('/admin/login')
            ->assertSet('step', 4);

        $this->assertGuest();
        $this->assertNull($admin->patient);
    }

    public function test_a_patient_can_reset_a_forgotten_password(): void
    {
        Notification::fake();
        $user = User::factory()->create(['role' => Role::PATIENT]);
        $this->get('/forgot-password')->assertOk();

        Livewire::test(ForgotPassword::class)->set('email', $user->email)->call('sendLink')->assertHasNoErrors();
        Livewire::test(ForgotPassword::class)->set('email', 'nobody@example.com')->call('sendLink')->assertHasNoErrors();

        Notification::assertCount(1);
        $token = Notification::sent($user, ResetPasswordNotification::class)->first()->token;
        $this->get("/reset-password/{$token}?email={$user->email}")->assertOk();

        Livewire::test(ResetPassword::class, ['token' => $token])
            ->set('email', $user->email)
            ->set('password', 'a-new-password')
            ->set('password_confirmation', 'a-new-password')
            ->call('resetPassword')
            ->assertRedirect('/login');

        $this->assertTrue(Hash::check('a-new-password', $user->fresh()->password));
        $this->assertFalse(Password::tokenExists($user, $token));
    }

    public function test_changing_a_password_signs_out_other_sessions(): void
    {
        $user = User::factory()->create(['role' => Role::PATIENT]);
        $this->actingAs($user)->get('/profile')->assertOk();

        // Another device changes the password while this session stays open.
        User::find($user->id)->update(['password' => 'changed-elsewhere']);
        $this->app['auth']->forgetGuards();

        $this->get('/profile')->assertRedirect('/login');
    }

    public function test_the_profile_page_changes_the_password(): void
    {
        $user = User::factory()->create(['role' => Role::PATIENT]);

        Livewire::actingAs($user)->test(UserProfile::class)
            ->set('currentPassword', 'password')
            ->set('newPassword', 'a-new-password')
            ->set('confirmNewPassword', 'a-new-password')
            ->call('updatePassword')
            ->assertHasNoErrors();

        $this->assertTrue(Hash::check('a-new-password', $user->fresh()->password));
    }

    public function test_demo_accounts_cannot_be_seeded_in_production(): void
    {
        $this->app['env'] = 'production';

        try {
            (new DatabaseSeeder)->run();
            $this->fail('The seeder should have refused to run.');
        } catch (RuntimeException) {
            $this->assertSame(0, User::count());
        } finally {
            $this->app['env'] = 'testing';
        }
    }

    public function test_the_root_user_command(): void
    {
        $this->artisan('clinic:create-root')
            ->expectsQuestion('Name', 'Owner')
            ->expectsQuestion('Email', 'owner@example.com')
            ->expectsQuestion('Password (at least 12 characters)', 'long-enough-password')
            ->assertSuccessful();

        $this->assertTrue(User::sole()->isRoot());
    }

    public function test_staff_cannot_use_the_patient_login_to_skip_the_second_factor(): void
    {
        $admin = User::factory()->create(['role' => Role::ADMIN]);

        $this->login($admin, 'password')->assertRedirect('/admin/login');
        $this->assertGuest();
    }

    public function test_the_panel_asks_staff_with_an_authenticator_for_a_code(): void
    {
        $admin = User::factory()->create(['role' => Role::ADMIN]);
        $admin->saveAppAuthenticationSecret(app(Google2FA::class)->generateSecretKey());
        $this->assertStringNotContainsString(
            $admin->getAppAuthenticationSecret(),
            DB::table('users')->value('app_authentication_secret'),
        );

        Livewire::test(PanelLogin::class)
            ->fillForm(['email' => $admin->email, 'password' => 'password'])
            ->call('authenticate');

        $this->assertGuest();
    }

    public function test_medical_records_need_a_confirmed_email(): void
    {
        Notification::fake();
        Livewire::test(Register::class)
            ->set('name', 'New Patient')
            ->set('email', 'new@example.com')
            ->set('password', 'password')
            ->set('dob', '1990-01-01')
            ->set('weight', '70')
            ->set('height', '170')
            ->call('register')
            ->assertHasNoErrors();

        $user = User::sole();
        $this->assertFalse($user->hasVerifiedEmail());
        $this->get('/appointments')->assertOk()->assertSee('confirm your email');
        $this->get('/verify-email')->assertOk();

        $url = Notification::sent($user, VerifyEmail::class)->first()->toMail($user)->actionUrl;
        $this->get($url)->assertRedirect('/appointments');
        $this->assertTrue($user->fresh()->hasVerifiedEmail());

        Livewire::test(UserProfile::class)
            ->set('email', 'changed@example.com')
            ->set('emailPassword', 'password')
            ->call('updateProfile')
            ->assertHasNoErrors();
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
        Notification::assertSentToTimes($user, VerifyEmail::class, 2);
    }

    private function login(User $user, string $password)
    {
        return Livewire::test(Login::class)
            ->set('email', $user->email)
            ->set('password', $password)
            ->call('login');
    }
}
