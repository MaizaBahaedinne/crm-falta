<?php

declare(strict_types=1);

use App\Core\Tenancy\TenantResolver;
use App\Modules\CRM\Models\Client;
use App\Modules\Events\Models\Event;
use App\Modules\Events\Models\EventConcept;
use App\Modules\Events\Services\EventReferenceGenerator;

it('précharge le catalogue de concepts du CDC à la création de l\'agence', function () {
    actingAsTenantOwner();

    expect(EventConcept::query()->count())->toBe(8)
        ->and(EventConcept::query()->pluck('name')->all())->toContain(
            'Olympiades', 'Escape Games', 'Carthago Games', 'Build & Race',
            'Pirates des Caraïbes', 'Ateliers végétaux', 'Aventures immersives', 'Ateliers créatifs',
        );
});

it('crée, modifie et archive un événement avec une référence unique auto', function () {
    actingAsTenantOwner();

    $this->post('/events', [
        'title' => 'Olympiades ACME',
        'starts_at' => now()->addMonth()->format('Y-m-d H:i'),
        'city' => 'Sousse',
        'expected_participants' => 150,
    ])->assertRedirect();

    $event = Event::query()->where('title', 'Olympiades ACME')->firstOrFail();
    expect($event->reference)->toBe('EV-'.now()->year.'-0001')
        ->and($event->status->value)->toBe('demande');

    $this->get("/events/{$event->id}")->assertOk();

    $this->put("/events/{$event->id}", [
        'title' => 'Olympiades ACME v2',
        'city' => 'Sfax',
    ])->assertRedirect();
    expect($event->refresh()->title)->toBe('Olympiades ACME v2');

    $this->delete("/events/{$event->id}")->assertRedirect();
    expect(Event::query()->find($event->id))->toBeNull()
        ->and(Event::withTrashed()->find($event->id))->not->toBeNull();
});

it('incrémente la référence par tenant indépendamment', function () {
    actingAsTenantOwner();
    $refA = app(EventReferenceGenerator::class)->createWithReference(['title' => 'A1'])->reference;
    $refA2 = app(EventReferenceGenerator::class)->createWithReference(['title' => 'A2'])->reference;

    actingAsTenantOwner(); // tenant B
    $refB = app(EventReferenceGenerator::class)->createWithReference(['title' => 'B1'])->reference;

    $year = now()->year;
    expect($refA)->toBe("EV-{$year}-0001")
        ->and($refA2)->toBe("EV-{$year}-0002")
        ->and($refB)->toBe("EV-{$year}-0001"); // chaque agence a sa propre séquence
});

it('isole les événements entre tenants', function () {
    actingAsTenantOwner();
    $eventA = Event::factory()->create();

    actingAsTenantOwner();
    session()->forget(TenantResolver::SESSION_KEY);

    $this->get("/events/{$eventA->id}")->assertNotFound();
    $this->put("/events/{$eventA->id}", ['title' => 'hack'])->assertNotFound();
    $this->delete("/events/{$eventA->id}")->assertNotFound();
});

it('refuse un client d\'un autre tenant sur un événement (SameTenant)', function () {
    actingAsTenantOwner();
    $clientA = Client::factory()->create();

    actingAsTenantOwner();
    session()->forget(TenantResolver::SESSION_KEY);

    $this->post('/events', [
        'title' => 'Intrusion',
        'client_id' => $clientA->id,
    ])->assertSessionHasErrors('client_id');
});

it('applique les permissions : un Animateur voit mais ne crée pas', function () {
    [, $tenant] = actingAsTenantOwner();
    $animateur = tenantMemberWithRole($tenant, 'Animateur');

    $this->actingAs($animateur);
    session()->forget(TenantResolver::SESSION_KEY);

    $this->get('/events')->assertOk();
    $this->post('/events', ['title' => 'Interdit'])->assertForbidden();
});
