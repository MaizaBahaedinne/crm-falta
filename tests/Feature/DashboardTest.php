<?php

namespace Tests\Feature;

use App\Core\Tenancy\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page()
    {
        $response = $this->get(route('dashboard'));
        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_users_with_a_tenant_can_visit_the_dashboard()
    {
        $user = User::factory()->create();
        Tenant::factory()->create()->users()->attach($user, ['is_owner' => true]);
        $this->actingAs($user);

        $response = $this->get(route('dashboard'));
        $response->assertOk();
    }

    public function test_authenticated_users_without_a_tenant_are_sent_to_onboarding()
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        // Phase 8 : un compte sans agence est guidé vers sa création.
        $response = $this->get(route('dashboard'));
        $response->assertRedirect(route('onboarding.create'));
    }
}
