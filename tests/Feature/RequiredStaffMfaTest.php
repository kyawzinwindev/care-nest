<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RequiredStaffMfaTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Filament reads this setting while registering routes, so it must be set before booting.
     */
    public function createApplication()
    {
        $_SERVER['CLINIC_REQUIRE_STAFF_MFA'] = 'true';

        try {
            return parent::createApplication();
        } finally {
            unset($_SERVER['CLINIC_REQUIRE_STAFF_MFA']);
        }
    }

    public function test_staff_must_set_up_a_second_factor_when_it_is_compulsory(): void
    {
        $this->actingAs(User::factory()->create(['role' => Role::ADMIN]))
            ->get('/admin')
            ->assertRedirectContains('multi-factor-authentication');
    }
}
