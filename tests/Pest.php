<?php

use App\Core\Tenancy\Models\Tenant;
use App\Core\Tenancy\TenantContext;
use App\Core\Tenancy\TenantService;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

pest()->extend(TestCase::class)
    ->in('Architecture');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}

/**
 * Crée une agence complète (rôles + défauts CRM) avec son propriétaire,
 * et s'authentifie comme lui. Retourne [$owner, $tenant].
 *
 * @return array{0: User, 1: Tenant}
 */
function actingAsTenantOwner(): array
{
    $owner = User::factory()->create();
    $tenant = app(TenantService::class)
        ->createTenant('Agence '.fake()->unique()->numberBetween(1, 999999), $owner);

    // Pour les factories/modèles créés directement dans le test (hors
    // requête HTTP, donc hors middleware tenant).
    app(TenantContext::class)->set($tenant);
    app(PermissionRegistrar::class)->setPermissionsTeamId($tenant->getKey());

    test()->actingAs($owner);

    return [$owner, $tenant];
}

/**
 * Crée un membre du tenant avec un rôle donné (mode teams spatie).
 */
function tenantMemberWithRole(Tenant $tenant, string $role): User
{
    $user = User::factory()->create();
    $tenant->users()->attach($user, ['is_owner' => false]);

    $registrar = app(PermissionRegistrar::class);
    $previous = $registrar->getPermissionsTeamId();
    $registrar->setPermissionsTeamId($tenant->getKey());

    try {
        $user->assignRole($role);
    } finally {
        $registrar->setPermissionsTeamId($previous);
    }

    return $user;
}
