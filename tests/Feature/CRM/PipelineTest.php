<?php

declare(strict_types=1);

use App\Core\Tenancy\TenantResolver;
use App\Modules\CRM\Models\Client;
use App\Modules\CRM\Models\Opportunity;
use App\Modules\CRM\Models\Pipeline;
use Spatie\Activitylog\Models\Activity;

it('crée le pipeline par défaut avec les 8 étapes du CDC à la création de l\'agence', function () {
    actingAsTenantOwner();

    $pipeline = Pipeline::default();

    expect($pipeline)->not->toBeNull()
        ->and($pipeline->stages()->count())->toBe(8)
        ->and($pipeline->stages()->pluck('name')->all())->toBe([
            'Nouveau prospect', 'Contact établi', 'Besoin identifié',
            'Proposition en préparation', 'Devis envoyé', 'Négociation',
            'Gagné', 'Perdu',
        ])
        ->and($pipeline->stages()->where('is_won', true)->value('name'))->toBe('Gagné')
        ->and($pipeline->stages()->where('is_lost', true)->value('name'))->toBe('Perdu');
});

it('crée une opportunité et historise chaque changement d\'étape', function () {
    actingAsTenantOwner();
    $pipeline = Pipeline::default();
    $first = $pipeline->stages()->firstOrFail();
    $next = $pipeline->stages()->where('position', 1)->firstOrFail();

    $this->post('/crm/opportunities', [
        'title' => 'Séminaire 300 pax',
        'stage_id' => $first->id,
        'amount' => 45000,
    ])->assertRedirect();

    $opportunity = Opportunity::query()->where('title', 'Séminaire 300 pax')->firstOrFail();
    expect($opportunity->pipeline_id)->toBe($pipeline->id);

    $this->patch("/crm/opportunities/{$opportunity->id}/move", [
        'stage_id' => $next->id,
    ])->assertRedirect();

    expect($opportunity->refresh()->stage_id)->toBe($next->id);

    $history = Activity::query()
        ->where('subject_type', Opportunity::class)
        ->where('subject_id', $opportunity->id)
        ->where('event', 'stage_changed')
        ->first();

    expect($history)->not->toBeNull()
        ->and($history->properties['from'])->toBe('Nouveau prospect')
        ->and($history->properties['to'])->toBe('Contact établi');
});

it('refuse de déplacer une opportunité vers une étape d\'un autre tenant', function () {
    actingAsTenantOwner();
    $pipeline = Pipeline::default();
    $opportunity = Opportunity::factory()->create([
        'pipeline_id' => $pipeline->id,
        'stage_id' => $pipeline->stages()->firstOrFail()->id,
    ]);
    $opportunityId = $opportunity->id;

    // Tenant B : son étape est invisible depuis A et inversement
    actingAsTenantOwner();
    session()->forget(TenantResolver::SESSION_KEY);
    $stageB = Pipeline::default()->stages()->firstOrFail();

    // B ne peut pas toucher l'opportunité de A
    $this->patch("/crm/opportunities/{$opportunityId}/move", ['stage_id' => $stageB->id])
        ->assertNotFound();
});

it('refuse la création d\'opportunité avec un client d\'un autre tenant (SameTenant)', function () {
    actingAsTenantOwner();
    $clientA = Client::factory()->create();

    actingAsTenantOwner();
    session()->forget(TenantResolver::SESSION_KEY);
    $stageB = Pipeline::default()->stages()->firstOrFail();

    $this->post('/crm/opportunities', [
        'title' => 'Intrusion',
        'stage_id' => $stageB->id,
        'client_id' => $clientA->id,
    ])->assertSessionHasErrors('client_id');
});
