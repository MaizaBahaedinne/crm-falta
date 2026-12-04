<?php

declare(strict_types=1);

use App\Core\Tenancy\Models\Tenant;
use App\Core\Tenancy\TenantResolver;
use App\Models\User;

it('refuse l\'accès métier à un utilisateur sans agence (redirigé vers l\'onboarding)', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertRedirect('/onboarding');

    // Requête API : refus explicite, jamais de redirection.
    $this->actingAs($user)
        ->getJson('/pwa/offline-data')
        ->assertForbidden();
});

it('refuse l\'accès aux membres d\'agences toutes suspendues, sans proposer d\'en créer une', function () {
    $tenant = Tenant::factory()->create(['status' => Tenant::STATUS_SUSPENDED]);
    $user = User::factory()->create();
    $tenant->users()->attach($user, ['is_owner' => true]);

    $this->actingAs($user)->get('/dashboard')->assertForbidden();
    $this->actingAs($user)->get('/onboarding')->assertRedirect('/dashboard');
});

it('résout le tenant depuis l\'appartenance de l\'utilisateur', function () {
    $tenant = Tenant::factory()->create();
    $user = User::factory()->create();
    $tenant->users()->attach($user, ['is_owner' => true]);

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertOk();

    expect(session(TenantResolver::SESSION_KEY))->toBe($tenant->id);
});

it('refuse l\'accès si la seule agence de l\'utilisateur est suspendue', function () {
    $tenant = Tenant::factory()->suspended()->create();
    $user = User::factory()->create();
    $tenant->users()->attach($user, ['is_owner' => true]);

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertForbidden();
});

it('ignore un tenant_id de session ne correspondant à aucune appartenance', function () {
    $mine = Tenant::factory()->create();
    $other = Tenant::factory()->create();
    $user = User::factory()->create();
    $mine->users()->attach($user, ['is_owner' => true]);

    // Même si la session est corrompue/manipulée, le serveur retombe
    // sur une appartenance réelle.
    $this->actingAs($user)
        ->withSession([TenantResolver::SESSION_KEY => $other->id])
        ->get('/dashboard')
        ->assertOk();

    expect(session(TenantResolver::SESSION_KEY))->toBe($mine->id);
});

it('permet de basculer vers une agence dont on est membre', function () {
    $first = Tenant::factory()->create();
    $second = Tenant::factory()->create();
    $user = User::factory()->create();
    $first->users()->attach($user, ['is_owner' => true]);
    $second->users()->attach($user, ['is_owner' => false]);

    $this->actingAs($user)
        ->post('/tenant/switch', ['tenant_id' => $second->id])
        ->assertRedirect(route('dashboard'))
        ->assertSessionHas('success');

    expect(session(TenantResolver::SESSION_KEY))->toBe($second->id);

    // Les données affichées sont ensuite celles de la nouvelle agence.
    $this->actingAs($user)->get('/dashboard')->assertOk()
        ->assertInertia(fn ($page) => $page->where('auth.currentTenantId', $second->id)->has('auth.tenants', 2));
});

it('refuse de basculer vers une agence suspendue', function () {
    $first = Tenant::factory()->create();
    $second = Tenant::factory()->create(['status' => Tenant::STATUS_SUSPENDED]);
    $user = User::factory()->create();
    $first->users()->attach($user, ['is_owner' => true]);
    $second->users()->attach($user, ['is_owner' => false]);

    $this->actingAs($user)
        ->post('/tenant/switch', ['tenant_id' => $second->id])
        ->assertForbidden();
});

it('refuse de basculer vers une agence dont on n\'est pas membre', function () {
    $mine = Tenant::factory()->create();
    $other = Tenant::factory()->create();
    $user = User::factory()->create();
    $mine->users()->attach($user, ['is_owner' => true]);

    $this->actingAs($user)
        ->post('/tenant/switch', ['tenant_id' => $other->id])
        ->assertForbidden();
});
