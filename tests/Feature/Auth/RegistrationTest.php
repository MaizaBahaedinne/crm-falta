<?php

namespace Tests\Feature\Auth;

use App\Core\SaaS\Enums\SubscriptionStatus;
use App\Models\User;
use Database\Seeders\SystemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Fortify\Features;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->skipUnlessFortifyHas(Features::registration());
    }

    public function test_registration_screen_can_be_rendered()
    {
        $response = $this->get(route('register'));

        $response->assertOk();
    }

    public function test_new_users_can_register()
    {
        $this->seed(SystemSeeder::class);

        $response = $this->post(route('register.store'), [
            'agency_name' => 'Événements Carthage',
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));

        // Phase 8 : l'inscription crée l'agence et démarre l'essai du plan Pro.
        $tenant = User::query()->where('email', 'test@example.com')->firstOrFail()->tenants()->firstOrFail();
        $subscription = $tenant->currentSubscription();

        $this->assertSame('Événements Carthage', $tenant->name);
        $this->assertSame(SubscriptionStatus::Trialing, $subscription?->status);
        $this->assertSame('pro', $subscription->plan?->slug);
    }

    public function test_registration_requires_an_agency_name()
    {
        $this->post(route('register.store'), [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertSessionHasErrors('agency_name');

        $this->assertGuest();
    }
}
