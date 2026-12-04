<?php

declare(strict_types=1);

use App\Core\Notifications\Channels\TenantDatabaseChannel;
use App\Core\Tenancy\TenantResolver;
use App\Models\User;
use App\Modules\Automation\Notifications\AutomationNotification;
use App\Modules\Events\Enums\EventStatus;
use App\Modules\Events\Models\Event;
use App\Modules\Events\Models\EventChecklistItem;
use NotificationChannels\WebPush\WebPushChannel;

/**
 * @return array{0: Event, 1: EventChecklistItem}
 */
function operationalEventWithItem(): array
{
    $event = Event::factory()->create([
        'status' => EventStatus::Preparation,
        'starts_at' => now()->addWeek(),
        'ends_at' => now()->addWeek()->addHours(5),
        'estimated_budget' => '12000.000',
    ]);
    $checklist = $event->checklists()->create(['name' => 'Logistique']);
    $item = $checklist->items()->create(['label' => 'Sono', 'position' => 1]);

    return [$event, $item];
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function syncOperation(EventChecklistItem $item, array $overrides = []): array
{
    return [
        'id' => fake()->uuid(),
        'type' => 'checklist_item.set',
        'item_id' => $item->id,
        'is_done' => true,
        'base_version' => $item->updated_at?->toIso8601String(),
        ...$overrides,
    ];
}

it('sert les données hors ligne opérationnelles sans données financières', function () {
    actingAsTenantOwner();
    [$event] = operationalEventWithItem();
    Event::factory()->create(['status' => EventStatus::Demande]); // hors périmètre

    $response = $this->getJson('/pwa/offline-data')->assertOk();

    expect($response->headers->get('Cache-Control'))->toContain('no-store')
        ->and($response->json('events'))->toHaveCount(1)
        ->and($response->json('events.0.id'))->toBe($event->id)
        ->and($response->json('events.0.checklists.0.items.0.label'))->toBe('Sono')
        ->and($response->json('events.0'))->not->toHaveKeys(['estimated_budget', 'actual_budget', 'client', 'client_id', 'notes']);
});

it('refuse les données hors ligne sans authentification', function () {
    $this->getJson('/pwa/offline-data')->assertUnauthorized();
});

it('applique les opérations hors ligne et reste idempotent', function () {
    actingAsTenantOwner();
    [, $item] = operationalEventWithItem();
    $operation = syncOperation($item);

    $this->postJson('/pwa/sync', ['operations' => [$operation]])
        ->assertOk()
        ->assertJsonPath('results.0.status', 'applied')
        ->assertJsonPath('results.0.item.is_done', true);

    expect($item->refresh()->is_done)->toBeTrue();

    // Rejouer la même opération (réponse perdue côté client) : sans effet.
    $this->postJson('/pwa/sync', ['operations' => [$operation]])
        ->assertJsonPath('results.0.status', 'applied');
    expect($item->refresh()->is_done)->toBeTrue();
});

it('signale un conflit quand l\'élément a changé côté serveur', function () {
    actingAsTenantOwner();
    [, $item] = operationalEventWithItem();

    // Vu hors ligne il y a une heure (non fait), puis modifié côté serveur
    // par un collègue (fait) ; l'utilisateur hors ligne le décoche.
    $base = now()->subHour()->toIso8601String();
    $item->update(['is_done' => true]);

    $this->postJson('/pwa/sync', ['operations' => [
        syncOperation($item, ['is_done' => false, 'base_version' => $base]),
    ]])
        ->assertOk()
        ->assertJsonPath('results.0.status', 'conflict')
        ->assertJsonPath('results.0.item.is_done', true);

    expect($item->refresh()->is_done)->toBeTrue();
});

it('isole les tenants et applique les permissions lors de la synchronisation', function () {
    [, $tenantA] = actingAsTenantOwner();
    [, $item] = operationalEventWithItem();

    // Membre sans events.update : refus.
    $animateur = tenantMemberWithRole($tenantA, 'Animateur');
    $this->actingAs($animateur);
    session()->forget(TenantResolver::SESSION_KEY);

    $this->postJson('/pwa/sync', ['operations' => [syncOperation($item)]])
        ->assertJsonPath('results.0.status', 'forbidden');

    // Propriétaire d'une autre agence : l'élément est invisible.
    actingAsTenantOwner();
    session()->forget(TenantResolver::SESSION_KEY);

    $this->postJson('/pwa/sync', ['operations' => [syncOperation($item)]])
        ->assertJsonPath('results.0.status', 'not_found');

    expect(EventChecklistItem::withoutGlobalScopes()->find($item->id)?->is_done)->toBeFalse();
});

it('valide le format des opérations', function () {
    actingAsTenantOwner();

    $this->postJson('/pwa/sync', ['operations' => [['type' => 'event.delete', 'item_id' => 1]]])
        ->assertUnprocessable();
});

it('enregistre et supprime un abonnement push', function () {
    [$owner] = actingAsTenantOwner();
    $endpoint = 'https://fcm.googleapis.com/fcm/send/abc123';

    $this->postJson('/pwa/push-subscriptions', [
        'endpoint' => $endpoint,
        'keys' => ['p256dh' => 'clé-publique', 'auth' => 'jeton'],
    ])->assertNoContent();

    expect($owner->pushSubscriptions()->count())->toBe(1);

    // Endpoint non HTTPS refusé.
    $this->postJson('/pwa/push-subscriptions', [
        'endpoint' => 'http://evil.test/push',
        'keys' => ['p256dh' => 'x', 'auth' => 'y'],
    ])->assertUnprocessable();

    $this->deleteJson('/pwa/push-subscriptions', ['endpoint' => $endpoint])->assertNoContent();

    expect($owner->pushSubscriptions()->count())->toBe(0);
});

it('n\'envoie en push que si VAPID est configuré et un appareil abonné', function () {
    $user = User::factory()->create();
    $notification = new AutomationNotification('Relancer le client', '/events/1');

    config(['webpush.vapid.public_key' => null]);
    expect($notification->via($user))->toBe([TenantDatabaseChannel::class]);

    config(['webpush.vapid.public_key' => 'BPublicKey', 'webpush.vapid.private_key' => 'PrivateKey']);
    expect($notification->via($user))->toBe([TenantDatabaseChannel::class]);

    $user->updatePushSubscription('https://push.example.test/sub', 'k', 't');
    expect($notification->via($user))->toBe([TenantDatabaseChannel::class, WebPushChannel::class]);

    // Configuration partielle (clé privée absente) : pas de push.
    config(['webpush.vapid.private_key' => null]);
    expect($notification->via($user))->toBe([TenantDatabaseChannel::class]);

    config(['webpush.vapid.private_key' => 'PrivateKey']);
    expect($notification->via($user))
        ->and($notification->toWebPush($user, $notification)->toArray())
        ->toMatchArray(['title' => 'Relancer le client', 'data' => ['url' => '/events/1']]);
});

it('expose la page de paramètres de l\'application', function () {
    actingAsTenantOwner();

    $this->get('/settings/application')->assertOk();
});
