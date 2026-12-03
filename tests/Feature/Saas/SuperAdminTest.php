<?php

declare(strict_types=1);

use App\Core\Security\DefaultRoles;
use App\Core\Tenancy\Models\Tenant;
use App\Models\User;
use Spatie\Permission\PermissionRegistrar;

it('refuse l\'espace plateforme à un utilisateur normal', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get('/saas')->assertForbidden();
    $this->actingAs($user)->get('/saas/tenants')->assertForbidden();
});

it('ouvre l\'espace plateforme au Super Admin SaaS', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['is_super_admin' => true])->save();

    $this->actingAs($admin)->get('/saas')->assertOk();
    $this->actingAs($admin)->get('/saas/tenants')->assertOk();
});

it('crée une agence avec son propriétaire et ses rôles par défaut', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['is_super_admin' => true])->save();

    $this->actingAs($admin)
        ->post('/saas/tenants', [
            'name' => 'Falta Agency',
            'owner_name' => 'Baha Maiza',
            'owner_email' => 'owner@falta.tn',
        ])
        ->assertRedirect();

    $tenant = Tenant::query()->where('name', 'Falta Agency')->firstOrFail();
    $owner = User::query()->where('email', 'owner@falta.tn')->firstOrFail();

    expect($owner->ownsTenant($tenant))->toBeTrue();

    app(PermissionRegistrar::class)->setPermissionsTeamId($tenant->getKey());
    expect($owner->hasRole(DefaultRoles::TENANT_OWNER))->toBeTrue()
        ->and($owner->can('settings.manage'))->toBeTrue();
});

it('le super admin n\'a pas d\'accès métier implicite aux données des agences', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['is_super_admin' => true])->save();

    // Sans appartenance à une agence, pas d'accès métier (CDC §21) :
    // il est renvoyé vers son espace plateforme.
    $this->actingAs($admin)->get('/dashboard')->assertRedirect(route('saas.dashboard'));
});

it('suspend et réactive une agence', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['is_super_admin' => true])->save();
    $tenant = Tenant::factory()->create();

    $this->actingAs($admin)
        ->patch("/saas/tenants/{$tenant->id}/status", ['status' => 'suspended'])
        ->assertRedirect();

    expect($tenant->refresh()->status)->toBe(Tenant::STATUS_SUSPENDED);

    $this->actingAs($admin)
        ->patch("/saas/tenants/{$tenant->id}/status", ['status' => 'active'])
        ->assertRedirect();

    expect($tenant->refresh()->status)->toBe(Tenant::STATUS_ACTIVE);
});
