<?php

declare(strict_types=1);

use App\Core\Tenancy\TenantContext;
use App\Modules\CRM\Models\Client;
use App\Modules\CRM\Models\Lead;
use App\Modules\Events\Models\Event;

/*
 * Régression : le modèle d'une URL ({client}, {event}…) doit être résolu
 * APRÈS l'identification de l'agence, sinon le scope tenant ne filtre pas
 * et l'id d'une autre agence est accessible.
 */
it('ne résout jamais un modèle d\'une autre agence depuis l\'URL', function () {
    actingAsTenantOwner();
    $client = Client::factory()->create();
    $lead = Lead::factory()->create();
    $event = Event::factory()->create();

    [$ownerB] = actingAsTenantOwner();
    app(TenantContext::class)->forget();

    $this->actingAs($ownerB);
    $this->get("/crm/clients/{$client->id}")->assertNotFound();
    $this->put("/crm/leads/{$lead->id}", ['name' => 'piraté'])->assertNotFound();
    $this->get("/events/{$event->id}")->assertNotFound();

    expect($lead->fresh()->name)->not->toBe('piraté');
});
