<?php

declare(strict_types=1);

use App\Core\Tenancy\TenantResolver;
use App\Models\User;
use App\Modules\CRM\Models\Client;
use App\Modules\Events\Enums\EventStatus;
use App\Modules\Events\Models\Event;
use Spatie\Activitylog\Models\Activity;

it('suit le workflow séquentiel et refuse les transitions interdites', function () {
    actingAsTenantOwner();
    $event = Event::factory()->create();

    // demande → qualification : OK
    $this->patch("/events/{$event->id}/status", ['status' => 'qualification'])
        ->assertRedirect()->assertSessionDoesntHaveErrors();
    expect($event->refresh()->status)->toBe(EventStatus::Qualification);

    // qualification → realisation : transition interdite
    $this->patch("/events/{$event->id}/status", ['status' => 'realisation'])
        ->assertSessionHasErrors('status');
    expect($event->refresh()->status)->toBe(EventStatus::Qualification);
});

it('refuse la confirmation sans client, responsable et dates valides', function () {
    [$owner] = actingAsTenantOwner();
    $event = Event::factory()->create([
        'client_id' => null,
        'manager_id' => null,
        'starts_at' => null,
        'status' => EventStatus::ValidationClient,
    ]);

    $this->patch("/events/{$event->id}/status", ['status' => 'confirme'])
        ->assertSessionHasErrors(['client_id', 'manager_id', 'starts_at']);

    // Avec les prérequis, la confirmation passe.
    $event->forceFill([
        'client_id' => Client::factory()->create()->id,
        'manager_id' => $owner->id,
        'starts_at' => now()->addMonth(),
        'ends_at' => now()->addMonth()->addHours(6),
    ])->save();

    $this->patch("/events/{$event->id}/status", ['status' => 'confirme'])
        ->assertRedirect()->assertSessionDoesntHaveErrors();
    expect($event->refresh()->status)->toBe(EventStatus::Confirme);
});

it('historise chaque changement de statut', function () {
    actingAsTenantOwner();
    $event = Event::factory()->create();

    $this->patch("/events/{$event->id}/status", ['status' => 'qualification']);

    $history = Activity::query()
        ->where('subject_type', Event::class)
        ->where('subject_id', $event->id)
        ->where('event', 'status_changed')
        ->first();

    expect($history)->not->toBeNull()
        ->and($history->properties['from'])->toBe('demande')
        ->and($history->properties['to'])->toBe('qualification');
});

it('réserve la confirmation et l\'annulation aux permissions dédiées', function () {
    [, $tenant] = actingAsTenantOwner();

    // Responsable opérationnel : events.update mais ni confirm ni cancel.
    $ops = tenantMemberWithRole($tenant, 'Responsable opérationnel');
    $event = Event::factory()->create(['status' => EventStatus::ValidationClient]);

    $this->actingAs($ops);
    session()->forget(TenantResolver::SESSION_KEY);

    $this->patch("/events/{$event->id}/status", ['status' => 'annule'])
        ->assertForbidden();
});

it('gère l\'équipe et les checklists d\'un événement', function () {
    [$owner, $tenant] = actingAsTenantOwner();
    $member = tenantMemberWithRole($tenant, 'Animateur');
    $event = Event::factory()->create();

    // Équipe
    $this->post("/events/{$event->id}/staff", ['user_id' => $member->id, 'role' => 'Animateur'])
        ->assertRedirect()->assertSessionDoesntHaveErrors();
    expect($event->staff()->count())->toBe(1);

    // Un utilisateur hors tenant est refusé
    $outsider = User::factory()->create();
    $this->post("/events/{$event->id}/staff", ['user_id' => $outsider->id])
        ->assertSessionHasErrors('user_id');

    // Checklist
    $this->post("/events/{$event->id}/checklists", ['name' => 'Logistique'])->assertRedirect();
    $checklist = $event->checklists()->firstOrFail();

    $this->post("/events/{$event->id}/checklists/{$checklist->id}/items", ['label' => 'Réserver le bus']);
    $item = $checklist->items()->firstOrFail();
    expect($item->is_done)->toBeFalse();

    $this->patch("/events/{$event->id}/checklists/{$checklist->id}/items/{$item->id}");
    expect($item->refresh()->is_done)->toBeTrue();
});
