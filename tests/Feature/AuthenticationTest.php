<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Livewire\Auth\ForgotPassword;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\ResetPassword;
use App\Livewire\BookingWizard\BookingWizard;
use App\Livewire\UserProfile;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Auth\Notifications\ResetPassword as ResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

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
            ->assertSee('Patient Details');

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
            ->assertRedirect('/admin')
            ->assertSet('step', 4);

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

    private function login(User $user, string $password)
    {
        return Livewire::test(Login::class)
            ->set('email', $user->email)
            ->set('password', $password)
            ->call('login');
    }
}
