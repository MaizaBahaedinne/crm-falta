<?php

declare(strict_types=1);

use App\Core\Notifications\InAppNotification;
use App\Core\Notifications\NotificationCategory;
use App\Core\Notifications\Notifier;
use App\Core\Tenancy\TenantResolver;
use App\Core\Tenancy\TenantService;
use App\Models\User;
use App\Modules\CRM\Models\Lead;
use App\Modules\Events\Enums\EventStatus;
use App\Modules\Events\Models\Event;
use App\Modules\Events\Models\EventStaff;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Artisan;

function inboxOf(User $user): Collection
{
    return DatabaseNotification::query()
        ->where('notifiable_type', $user->getMorphClass())
        ->where('notifiable_id', $user->id)
        ->get();
}

it('notifie le nouveau responsable d\'un prospect, jamais l\'auteur de l\'action', function () {
    [$owner, $tenant] = actingAsTenantOwner();
    $sales = tenantMemberWithRole($tenant, 'Commercial');

    $lead = Lead::factory()->create(['owner_id' => $sales->id, 'name' => 'Société Atlas']);
    Lead::factory()->create(['owner_id' => $owner->id]); // l'auteur s'attribue : rien
    $lead->update(['city' => 'Sousse']); // autre champ modifié : pas de nouvelle notification

    $notifications = inboxOf($sales);
    expect($notifications)->toHaveCount(1)
        ->and($notifications->first()->data['title'])->toContain('Société Atlas')
        ->and($notifications->first()->data['category'])->toBe('assignments')
        ->and($notifications->first()->tenant_id)->toBe($tenant->id)
        ->and(inboxOf($owner))->toHaveCount(0);
});

it('notifie l\'équipe d\'un événement de son affectation et de ses changements de statut', function () {
    [, $tenant] = actingAsTenantOwner();
    $chef = tenantMemberWithRole($tenant, 'Chef de projet événementiel');
    $event = Event::factory()->create(['status' => EventStatus::Preparation]);

    EventStaff::query()->create(['event_id' => $event->id, 'user_id' => $chef->id, 'role' => 'Coordination']);
    $event->forceFill(['status' => EventStatus::Annule])->save();

    $titles = inboxOf($chef)->pluck('data.title');
    expect($titles)->toHaveCount(2)
        ->and($titles->implode(' | '))->toContain("Vous êtes affecté à l'événement")
        ->and($titles->implode(' | '))->toContain('Annulé')
        ->and(inboxOf($chef)->last()->data['level'])->toBe('danger');
});

it('n\'affiche que les notifications de l\'agence active et permet de les lire', function () {
    [$owner, $tenant] = actingAsTenantOwner();
    $other = app(TenantService::class)->createTenant('Autre agence', User::factory()->create());
    $other->users()->attach($owner, ['is_owner' => false]);

    $notifier = app(Notifier::class);
    auth()->logout(); // le Notifier exclut l'auteur courant
    $notifier->send($owner, new InAppNotification(NotificationCategory::Finance, 'Ici', null, '/finance/invoices/1', 'info', $tenant->id));
    $notifier->send($owner, new InAppNotification(NotificationCategory::Finance, 'Ailleurs', null, null, 'info', $other->id));
    $notifier->send($owner, new InAppNotification(NotificationCategory::Billing, 'Plateforme', null, null, 'info', null));

    $this->actingAs($owner)->withSession([TenantResolver::SESSION_KEY => $tenant->id]);

    $feed = $this->getJson('/notifications/feed')->assertOk()->json();
    expect($feed['unread'])->toBe(2)
        ->and(collect($feed['items'])->pluck('title')->sort()->values()->all())->toBe(['Ici', 'Plateforme']);

    $this->get('/dashboard')->assertInertia(fn ($page) => $page->where('auth.unreadNotifications', 2));

    // Ouvrir : marque comme lue et redirige vers la cible interne.
    $id = collect($feed['items'])->firstWhere('title', 'Ici')['id'];
    $this->get("/notifications/{$id}/open")->assertRedirect('/finance/invoices/1');
    expect($this->getJson('/notifications/feed')->json('unread'))->toBe(1);

    // Impossible d'agir sur la notification d'une autre agence.
    $foreign = inboxOf($owner)->firstWhere('data.title', 'Ailleurs');
    $this->post("/notifications/{$foreign->id}/read")->assertNotFound();

    $this->post('/notifications/read-all')->assertSessionHas('success');
    expect($this->getJson('/notifications/feed')->json('unread'))->toBe(0)
        ->and($foreign->fresh()->read_at)->toBeNull();

    $this->get('/notifications')->assertInertia(fn ($page) => $page->component('notifications/Index')->has('notifications.data', 2));
});

it('refuse les redirections externes', function () {
    [$owner, $tenant] = actingAsTenantOwner();
    auth()->logout();
    app(Notifier::class)->send($owner, new InAppNotification(NotificationCategory::Team, 'Piège', null, '//evil.test', 'info', $tenant->id));

    $id = inboxOf($owner)->first()->id;
    $this->actingAs($owner)->withSession([TenantResolver::SESSION_KEY => $tenant->id])
        ->get("/notifications/{$id}/open")->assertRedirect(route('notifications.index'));
});

it('respecte les préférences par catégorie', function () {
    [$owner, $tenant] = actingAsTenantOwner();
    $sales = tenantMemberWithRole($tenant, 'Commercial');

    $this->actingAs($sales)
        ->put('/settings/notifications', ['preferences' => ['assignments' => ['in_app' => false, 'push' => false]]])
        ->assertSessionHas('success');

    $this->actingAs($owner);
    Lead::factory()->create(['owner_id' => $sales->id]);

    expect(inboxOf($sales))->toHaveCount(0);

    $this->actingAs($sales)->get('/settings/notifications')
        ->assertInertia(fn ($page) => $page->component('settings/Notifications')
            ->where('preferences.assignments.in_app', false)
            ->where('preferences.finance.in_app', true));
});

it('notifie le nouveau membre ajouté à l\'équipe', function () {
    [, $tenant] = actingAsTenantOwner();

    $this->post('/team', [
        'name' => 'Ines', 'email' => 'ines@example.tn', 'password' => 'password123', 'role' => 'Collaborateur',
    ])->assertSessionHas('success');

    $ines = User::query()->where('email', 'ines@example.tn')->firstOrFail();
    expect(inboxOf($ines)->first()->data['title'])->toBe("Vous avez rejoint l'agence {$tenant->name}");
});

it('signale la veille les événements du lendemain via la tâche planifiée', function () {
    [, $tenant] = actingAsTenantOwner();
    $chef = tenantMemberWithRole($tenant, 'Chef de projet événementiel');
    $event = Event::factory()->create(['status' => EventStatus::Confirme, 'manager_id' => $chef->id, 'starts_at' => now()->addDay()->setTime(10, 0)]);
    auth()->logout();
    DatabaseNotification::query()->delete();

    Artisan::call('notifications:scan');

    expect(inboxOf($chef)->pluck('data.title')->all())->toBe(["Demain : {$event->title}"]);
});
