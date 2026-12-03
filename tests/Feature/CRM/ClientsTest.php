<?php

declare(strict_types=1);

use App\Core\Tenancy\TenantResolver;
use App\Modules\CRM\Models\Client;
use Spatie\Activitylog\Models\Activity;

it('liste, crée, modifie et archive un client', function () {
    actingAsTenantOwner();

    $this->get('/crm/clients')->assertOk();

    $this->post('/crm/clients', [
        'type' => 'company',
        'name' => 'Société Test SARL',
        'email' => 'contact@test.tn',
        'status' => 'active',
    ])->assertRedirect();

    $client = Client::query()->where('name', 'Société Test SARL')->firstOrFail();

    $this->get("/crm/clients/{$client->id}")->assertOk();

    $this->put("/crm/clients/{$client->id}", [
        'type' => 'company',
        'name' => 'Société Test SARL',
        'status' => 'inactive',
        'force' => true,
    ])->assertRedirect();

    expect($client->refresh()->status)->toBe('inactive');

    $this->delete("/crm/clients/{$client->id}")->assertRedirect();
    expect(Client::query()->find($client->id))->toBeNull()
        ->and(Client::withTrashed()->find($client->id))->not->toBeNull(); // soft delete
});

it('détecte les doublons par email et permet de forcer', function () {
    actingAsTenantOwner();
    Client::factory()->create(['email' => 'dup@test.tn']);

    $payload = ['type' => 'company', 'name' => 'Doublon', 'email' => 'dup@test.tn', 'status' => 'active'];

    $this->post('/crm/clients', $payload)->assertSessionHasErrors('duplicate');

    $this->post('/crm/clients', [...$payload, 'force' => true])->assertSessionDoesntHaveErrors();
});

it('isole les clients entre tenants (lecture, modification, suppression)', function () {
    actingAsTenantOwner();
    $clientA = Client::factory()->create();

    // Tenant B
    [$ownerB] = actingAsTenantOwner();
    session()->forget(TenantResolver::SESSION_KEY);

    $this->get("/crm/clients/{$clientA->id}")->assertNotFound();
    $this->put("/crm/clients/{$clientA->id}", ['type' => 'company', 'name' => 'hack', 'status' => 'active'])->assertNotFound();
    $this->delete("/crm/clients/{$clientA->id}")->assertNotFound();
});

it('exporte uniquement les clients du tenant courant en CSV', function () {
    actingAsTenantOwner();
    Client::factory()->create(['name' => 'ClientDeA']);

    actingAsTenantOwner();
    session()->forget(TenantResolver::SESSION_KEY);
    Client::factory()->create(['name' => 'ClientDeB']);

    $response = $this->get('/crm/clients/export');
    $response->assertOk();

    $csv = $response->streamedContent();
    expect($csv)->toContain('ClientDeB')->not->toContain('ClientDeA');
});

it('applique les permissions : un Animateur ne voit pas les clients, un Commercial ne supprime pas', function () {
    [, $tenant] = actingAsTenantOwner();

    $animateur = tenantMemberWithRole($tenant, 'Animateur');
    $this->actingAs($animateur)->get('/crm/clients')->assertForbidden();

    $commercial = tenantMemberWithRole($tenant, 'Commercial');
    $this->actingAs($commercial);
    session()->forget(TenantResolver::SESSION_KEY);

    $this->post('/crm/clients', [
        'type' => 'company', 'name' => 'Par Commercial', 'status' => 'active',
    ])->assertRedirect();

    $client = Client::query()->where('name', 'Par Commercial')->firstOrFail();
    $this->delete("/crm/clients/{$client->id}")->assertForbidden();
});

it('gère les contacts multiples d\'un client', function () {
    actingAsTenantOwner();
    $client = Client::factory()->create();

    $this->post("/crm/clients/{$client->id}/contacts", [
        'name' => 'Ali Contact', 'role' => 'DG', 'email' => 'ali@client.tn', 'is_primary' => true,
    ])->assertRedirect();

    expect($client->contacts()->count())->toBe(1);

    $contact = $client->contacts()->first();
    $this->delete("/crm/clients/{$client->id}/contacts/{$contact->id}")->assertRedirect();
    expect($client->contacts()->count())->toBe(0);
});

it('historise les modifications d\'un client (activity log)', function () {
    actingAsTenantOwner();
    $client = Client::factory()->create(['status' => 'active']);

    $client->update(['status' => 'inactive']);

    expect(
        Activity::query()
            ->where('subject_type', Client::class)
            ->where('subject_id', $client->id)
            ->count()
    )->toBeGreaterThanOrEqual(2); // created + updated
});
