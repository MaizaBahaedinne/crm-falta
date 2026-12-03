<?php

declare(strict_types=1);

use App\Core\Tenancy\TenantResolver;
use App\Modules\Events\Enums\EventStatus;
use App\Modules\Events\Models\Event;
use App\Modules\Events\Models\Resource;
use App\Modules\Vendors\Models\Vendor;

it('gère les prestataires : CRUD, affectation à un événement et notation', function () {
    actingAsTenantOwner();

    // CRUD
    $this->post('/vendors', ['name' => 'Traiteur Bouzid', 'type' => 'traiteur'])->assertRedirect();
    $vendor = Vendor::query()->where('name', 'Traiteur Bouzid')->firstOrFail();

    // Affectation à un événement avec coût
    $event = Event::factory()->create();
    $this->post("/events/{$event->id}/vendors", [
        'vendor_id' => $vendor->id,
        'service' => 'Déjeuner 150 pax',
        'cost' => 12000,
    ])->assertRedirect()->assertSessionDoesntHaveErrors();

    $prestation = $event->vendors()->firstOrFail();
    expect($prestation->cost)->toBe('12000.000');

    // Notation interne (historique des prestations, CDC §10)
    $this->put("/events/{$event->id}/vendors/{$prestation->id}", ['rating' => 4])
        ->assertRedirect();
    expect($prestation->refresh()->rating)->toBe(4);

    // La moyenne apparaît sur la liste des prestataires
    $this->get('/vendors')->assertOk();
});

it('isole les prestataires entre tenants', function () {
    actingAsTenantOwner();
    $vendorA = Vendor::factory()->create();

    actingAsTenantOwner();
    session()->forget(TenantResolver::SESSION_KEY);

    $this->put("/vendors/{$vendorA->id}", ['name' => 'hack', 'type' => 'traiteur'])->assertNotFound();

    // Affecter le prestataire d'un autre tenant à son propre événement : refusé
    $event = Event::factory()->create();
    $this->post("/events/{$event->id}/vendors", ['vendor_id' => $vendorA->id])
        ->assertSessionHasErrors('vendor_id');
});

it('détecte les conflits de réservation de ressources (CDC §20-7)', function () {
    actingAsTenantOwner();
    $resource = Resource::query()->create(['name' => 'Bus 50 places', 'category' => 'véhicule']);

    $event1 = Event::factory()->create([
        'starts_at' => '2027-03-10 09:00:00',
        'ends_at' => '2027-03-10 18:00:00',
    ]);
    $overlapping = Event::factory()->create([
        'starts_at' => '2027-03-10 14:00:00',
        'ends_at' => '2027-03-10 22:00:00',
    ]);
    $disjoint = Event::factory()->create([
        'starts_at' => '2027-03-11 09:00:00',
        'ends_at' => '2027-03-11 18:00:00',
    ]);

    // Première réservation : OK
    $this->post("/events/{$event1->id}/resources", ['resource_id' => $resource->id])
        ->assertRedirect()->assertSessionDoesntHaveErrors();

    // Créneau chevauchant : refusé
    $this->post("/events/{$overlapping->id}/resources", ['resource_id' => $resource->id])
        ->assertSessionHasErrors('resource_id');
    expect($overlapping->resources()->count())->toBe(0);

    // Créneau disjoint : OK
    $this->post("/events/{$disjoint->id}/resources", ['resource_id' => $resource->id])
        ->assertRedirect()->assertSessionDoesntHaveErrors();
});

it('ignore les événements annulés dans la détection de conflits', function () {
    actingAsTenantOwner();
    $resource = Resource::query()->create(['name' => 'Sono principale']);

    $cancelled = Event::factory()->create([
        'starts_at' => '2027-04-01 09:00:00',
        'ends_at' => '2027-04-01 18:00:00',
    ]);
    $cancelled->resources()->create(['resource_id' => $resource->id]);
    $cancelled->forceFill(['status' => EventStatus::Annule])->save();

    $event = Event::factory()->create([
        'starts_at' => '2027-04-01 10:00:00',
        'ends_at' => '2027-04-01 20:00:00',
    ]);

    $this->post("/events/{$event->id}/resources", ['resource_id' => $resource->id])
        ->assertRedirect()->assertSessionDoesntHaveErrors();
});

it('refuse de réserver une ressource pour un événement sans dates', function () {
    actingAsTenantOwner();
    $resource = Resource::query()->create(['name' => 'Tentes']);
    $event = Event::factory()->create(['starts_at' => null, 'ends_at' => null]);

    $this->post("/events/{$event->id}/resources", ['resource_id' => $resource->id])
        ->assertSessionHasErrors('resource_id');
});

it('refuse la ressource d\'un autre tenant (SameTenant)', function () {
    actingAsTenantOwner();
    $resourceA = Resource::query()->create(['name' => 'Scène mobile']);

    actingAsTenantOwner();
    session()->forget(TenantResolver::SESSION_KEY);
    $event = Event::factory()->create(['starts_at' => '2027-05-01 09:00:00']);

    $this->post("/events/{$event->id}/resources", ['resource_id' => $resourceA->id])
        ->assertSessionHasErrors('resource_id');
});
