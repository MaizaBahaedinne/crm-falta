<?php

declare(strict_types=1);

use App\Core\Tenancy\Models\Tenant;
use App\Core\Tenancy\TenantService;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\PermissionRegistrar;

function platformAdmin(): User
{
    $admin = User::factory()->create();
    $admin->forceFill(['is_super_admin' => true])->save();

    return $admin;
}

/** @return array{0: User, 1: Tenant} */
function agencyWithOwner(): array
{
    $owner = User::factory()->create();
    $tenant = app(TenantService::class)->createTenant('Agence '.fake()->unique()->numberBetween(1, 999999), $owner);

    return [$owner, $tenant];
}

function rolesIn(User $user, Tenant $tenant): array
{
    $registrar = app(PermissionRegistrar::class);
    $registrar->setPermissionsTeamId($tenant->id);
    $user->unsetRelation('roles');

    return $user->fresh()->getRoleNames()->all();
}

it('réserve la gestion des utilisateurs au Super Admin', function () {
    [$owner] = agencyWithOwner();

    $this->actingAs($owner)->get('/saas/users')->assertForbidden();
    $this->actingAs(platformAdmin())->get('/saas/users')->assertOk();
});

it('liste, recherche et filtre les comptes avec leurs agences et rôles', function () {
    [$owner, $tenant] = agencyWithOwner();
    $owner->update(['name' => 'Yasmine Trabelsi']);
    User::factory()->create(['name' => 'Karim Sans Agence']);

    $this->actingAs(platformAdmin())
        ->get('/saas/users?search=Yasmine')
        ->assertInertia(fn ($page) => $page
            ->component('saas/Users')
            ->has('users.data', 1)
            ->where('users.data.0.tenants.0.name', $tenant->name)
            ->where('users.data.0.tenants.0.is_owner', true)
            ->where('users.data.0.tenants.0.roles', ['Tenant Owner']));

    $this->get('/saas/users?status=no_tenant')
        ->assertInertia(fn ($page) => $page->where('users.data', fn ($rows) => collect($rows)->pluck('name')->contains('Karim Sans Agence')
            && ! collect($rows)->pluck('name')->contains('Yasmine Trabelsi')));
});

it('suspend un compte : sessions fermées, connexion refusée, session active coupée', function () {
    // Sessions en base, comme en production.
    config(['session.driver' => 'database']);
    [$owner] = agencyWithOwner();
    $admin = platformAdmin();
    DB::table('sessions')->insert(['id' => 'abc', 'user_id' => $owner->id, 'payload' => '', 'last_activity' => time()]);

    $this->actingAs($admin)
        ->post("/saas/users/{$owner->id}/suspend", ['reason' => 'Compte compromis'])
        ->assertSessionHas('success');

    expect($owner->fresh()->isSuspended())->toBeTrue()
        ->and(DB::table('sessions')->where('user_id', $owner->id)->exists())->toBeFalse()
        ->and(Activity::query()->where('log_name', 'saas')->where('event', 'suspended')->exists())->toBeTrue();

    // Une session encore ouverte est coupée à la requête suivante.
    $this->actingAs($owner->fresh())->get('/dashboard')->assertRedirect(route('login'));
    $this->assertGuest();

    // Et la connexion par mot de passe est refusée.
    $this->post('/login', ['email' => $owner->email, 'password' => 'password'])
        ->assertSessionHasErrors('email');
    $this->assertGuest();

    // Réactivation : la connexion refonctionne.
    $this->actingAs($admin)->post("/saas/users/{$owner->id}/reactivate");
    auth()->logout();
    $this->post('/login', ['email' => $owner->email, 'password' => 'password']);
    $this->assertAuthenticatedAs($owner->fresh());
    expect($owner->fresh()->last_login_at)->not->toBeNull();
});

it('empêche de se suspendre soi-même ou de retirer le dernier Super Admin', function () {
    $admin = platformAdmin();

    $this->actingAs($admin)->post("/saas/users/{$admin->id}/suspend")->assertSessionHasErrors('user');
    $this->post("/saas/users/{$admin->id}/super-admin", ['value' => false])->assertSessionHasErrors('user');

    // Avec un second Super Admin, l'un peut retirer les droits de l'autre.
    $other = platformAdmin();
    $this->post("/saas/users/{$other->id}/super-admin", ['value' => false])->assertSessionHas('success');
    expect($other->fresh()->isSuperAdmin())->toBeFalse();
});

it('accorde les droits Super Admin', function () {
    [$owner] = agencyWithOwner();

    $this->actingAs(platformAdmin())
        ->post("/saas/users/{$owner->id}/super-admin", ['value' => true])
        ->assertSessionHas('success');

    expect($owner->fresh()->isSuperAdmin())->toBeTrue();
});

it('crée un compte rattaché à une agence et envoie le lien de mot de passe', function () {
    Notification::fake();
    [, $tenant] = agencyWithOwner();

    $this->actingAs(platformAdmin())
        ->post('/saas/users', [
            'name' => 'Nour Gharbi',
            'email' => 'nour@example.tn',
            'tenant_id' => $tenant->id,
            'role' => 'Commercial',
        ])
        ->assertRedirect();

    $user = User::query()->where('email', 'nour@example.tn')->firstOrFail();

    expect($user->belongsToTenant($tenant))->toBeTrue()
        ->and($user->hasVerifiedEmail())->toBeTrue()
        ->and(rolesIn($user, $tenant))->toBe(['Commercial']);
    Notification::assertSentTo($user, ResetPassword::class);
});

it('ajoute, change le rôle et retire un utilisateur d\'une agence', function () {
    [, $tenant] = agencyWithOwner();
    $user = User::factory()->create();
    $this->actingAs(platformAdmin());

    $this->post("/saas/users/{$user->id}/memberships", ['tenant_id' => $tenant->id, 'role' => 'Collaborateur'])
        ->assertSessionHas('success');
    expect(rolesIn($user, $tenant))->toBe(['Collaborateur']);

    $this->put("/saas/users/{$user->id}/memberships/{$tenant->id}", ['role' => 'Responsable financier'])
        ->assertSessionHas('success');
    expect(rolesIn($user, $tenant))->toBe(['Responsable financier']);

    $this->delete("/saas/users/{$user->id}/memberships/{$tenant->id}")->assertSessionHas('success');
    expect($user->fresh()->belongsToTenant($tenant))->toBeFalse()
        ->and(rolesIn($user, $tenant))->toBe([]);
});

it('ne retire pas le propriétaire de son agence', function () {
    [$owner, $tenant] = agencyWithOwner();

    $this->actingAs(platformAdmin())
        ->delete("/saas/users/{$owner->id}/memberships/{$tenant->id}")
        ->assertSessionHasErrors('tenant');

    expect($owner->fresh()->belongsToTenant($tenant))->toBeTrue();
});

it('désactive la 2FA, vérifie l\'email et envoie un lien de réinitialisation', function () {
    Notification::fake();
    $user = User::factory()->unverified()->withTwoFactor()->create();
    $this->actingAs(platformAdmin());

    $this->post("/saas/users/{$user->id}/two-factor-reset")->assertSessionHas('success');
    $this->post("/saas/users/{$user->id}/verify-email")->assertSessionHas('success');
    $this->post("/saas/users/{$user->id}/password-reset")->assertSessionHas('success');

    $user->refresh();
    expect($user->two_factor_secret)->toBeNull()
        ->and($user->two_factor_confirmed_at)->toBeNull()
        ->and($user->hasVerifiedEmail())->toBeTrue();
    Notification::assertSentTo($user, ResetPassword::class);

    $this->get("/saas/users/{$user->id}")
        ->assertInertia(fn ($page) => $page->component('saas/UserShow')->has('activity', 3));
});
