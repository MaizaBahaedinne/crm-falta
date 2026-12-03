<?php

declare(strict_types=1);

use App\Core\Tenancy\TenantResolver;
use App\Modules\CRM\Models\Client;
use App\Modules\CRM\Models\Lead;
use App\Modules\CRM\Models\Opportunity;

it('crée un prospect et le convertit en client + opportunité sans perdre l\'historique', function () {
    actingAsTenantOwner();

    $this->post('/crm/leads', [
        'name' => 'Sami Prospect',
        'company' => 'ACME Tunisie',
        'email' => 'sami@acme.tn',
        'event_type' => 'Team Building',
        'participants' => 150,
        'city' => 'Sousse',
        'budget_estimate' => 25000,
    ])->assertRedirect();

    $lead = Lead::query()->where('email', 'sami@acme.tn')->firstOrFail();

    $this->post("/crm/leads/{$lead->id}/convert")->assertRedirect();

    $lead->refresh();
    expect($lead->status)->toBe(Lead::STATUS_CONVERTED)
        ->and($lead->client_id)->not->toBeNull()
        ->and($lead->opportunity_id)->not->toBeNull()
        ->and($lead->trashed())->toBeFalse(); // le prospect est conservé (CDC §7.2)

    $client = Client::query()->findOrFail($lead->client_id);
    expect($client->name)->toBe('ACME Tunisie')
        ->and($client->contacts()->where('is_primary', true)->value('name'))->toBe('Sami Prospect');

    $opportunity = Opportunity::query()->findOrFail($lead->opportunity_id);
    expect($opportunity->title)->toContain('Team Building')
        ->and($opportunity->amount)->toBe('25000.000')
        ->and($opportunity->stage->name)->toBe('Nouveau prospect');

    // Une deuxième conversion est refusée.
    $this->post("/crm/leads/{$lead->id}/convert")->assertForbidden();
});

it('isole les prospects entre tenants', function () {
    actingAsTenantOwner();
    $leadA = Lead::factory()->create();

    actingAsTenantOwner();
    session()->forget(TenantResolver::SESSION_KEY);

    $this->put("/crm/leads/{$leadA->id}", ['name' => 'hack'])->assertNotFound();
    $this->post("/crm/leads/{$leadA->id}/convert")->assertNotFound();
});

it('refuse owner_id hors du tenant (règle TenantMember)', function () {
    [, $tenantA] = actingAsTenantOwner();
    [$ownerB] = actingAsTenantOwner();

    // Revenir sur le tenant A
    $ownerA = $tenantA->users()->first();
    $this->actingAs($ownerA);
    session()->forget(TenantResolver::SESSION_KEY);

    // ownerB n'est pas membre du tenant A
    $this->post('/crm/leads', [
        'name' => 'Test',
        'owner_id' => $ownerB->id,
    ])->assertSessionHasErrors('owner_id');
});
