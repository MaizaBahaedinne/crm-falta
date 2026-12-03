<?php

declare(strict_types=1);

use App\Core\Tenancy\TenantResolver;
use App\Models\User;
use Spatie\Permission\PermissionRegistrar;

it('permet au propriétaire d\'ajouter, changer le rôle et retirer un collaborateur', function () {
    [, $tenant] = actingAsTenantOwner();

    // Ajout d'un nouveau compte
    $this->post('/team', [
        'name' => 'Sana Collab',
        'email' => 'sana@falta.tn',
        'password' => 'MotDePasse123',
        'role' => 'Commercial',
    ])->assertRedirect()->assertSessionDoesntHaveErrors();

    $member = User::query()->where('email', 'sana@falta.tn')->firstOrFail();
    expect($member->belongsToTenant($tenant))->toBeTrue();

    app(PermissionRegistrar::class)->setPermissionsTeamId($tenant->getKey());
    expect($member->hasRole('Commercial'))->toBeTrue();

    // La page équipe liste les 2 membres
    $this->get('/team')->assertOk();

    // Changement de rôle
    $this->put("/team/{$member->id}", ['role' => 'Animateur'])->assertRedirect();
    expect($member->fresh()->hasRole('Animateur'))->toBeTrue()
        ->and($member->fresh()->hasRole('Commercial'))->toBeFalse();

    // Retrait
    $this->delete("/team/{$member->id}")->assertRedirect();
    expect($member->fresh()->belongsToTenant($tenant))->toBeFalse();
});

it('rattache un compte existant à une deuxième agence (multi-agences)', function () {
    // L'utilisateur existe déjà comme owner de l'agence A
    [$userA] = actingAsTenantOwner();

    // L'agence B l'ajoute par email : pas de nouveau compte créé
    [, $tenantB] = actingAsTenantOwner();
    session()->forget(TenantResolver::SESSION_KEY);

    $this->post('/team', [
        'name' => 'peu importe',
        'email' => $userA->email,
        'role' => 'Chef de projet événementiel',
    ])->assertRedirect()->assertSessionDoesntHaveErrors();

    expect(User::query()->where('email', $userA->email)->count())->toBe(1)
        ->and($userA->fresh()->tenants()->count())->toBe(2);
});

it('refuse un doublon de membre et exige un mot de passe pour un nouveau compte', function () {
    [$owner] = actingAsTenantOwner();

    // Déjà membre
    $this->post('/team', [
        'name' => 'X', 'email' => $owner->email, 'role' => 'Commercial',
    ])->assertSessionHasErrors('email');

    // Nouveau compte sans mot de passe
    $this->post('/team', [
        'name' => 'Y', 'email' => 'nouveau@falta.tn', 'role' => 'Commercial',
    ])->assertSessionHasErrors('password');
});

it('protège le propriétaire et interdit l\'auto-retrait', function () {
    [$owner, $tenant] = actingAsTenantOwner();

    // Un admin d'agence ne peut pas modifier le propriétaire
    $admin = tenantMemberWithRole($tenant, "Administrateur d'agence");
    $this->actingAs($admin);
    session()->forget(TenantResolver::SESSION_KEY);

    $this->put("/team/{$owner->id}", ['role' => 'Animateur'])->assertForbidden();
    $this->delete("/team/{$owner->id}")->assertForbidden();

    // Et ne peut pas se retirer lui-même
    $this->delete("/team/{$admin->id}")->assertForbidden();
});

it('réserve la gestion d\'équipe à users.manage et isole entre tenants', function () {
    [, $tenant] = actingAsTenantOwner();
    $commercial = tenantMemberWithRole($tenant, 'Commercial');

    $this->actingAs($commercial);
    session()->forget(TenantResolver::SESSION_KEY);
    $this->get('/team')->assertForbidden();

    // Un membre d'une autre agence est introuvable (404)
    [$ownerB] = actingAsTenantOwner();
    session()->forget(TenantResolver::SESSION_KEY);
    $outsideMember = tenantMemberWithRole($tenant, 'Animateur');

    $this->put("/team/{$outsideMember->id}", ['role' => 'Commercial'])->assertNotFound();
});
