<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RequiredStaffMfaTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Filament reads this setting while registering routes, so it must be set before booting.
     * It is set in the config, because a value in .env would replace an environment variable.
     */
    public function createApplication()
    {
        $app = require Application::inferBasePath().'/bootstrap/app.php';
        $app->afterBootstrapping(LoadConfiguration::class, fn () => $app['config']->set('clinic.require_staff_mfa', true));
        $app->make(Kernel::class)->bootstrap();

        return $app;
    }

    public function test_staff_must_set_up_a_second_factor_when_it_is_compulsory(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::ADMIN]))
            ->get('/admin')
            ->assertRedirectContains('multi-factor-authentication');
    }
}
