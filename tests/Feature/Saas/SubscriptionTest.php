<?php

declare(strict_types=1);

use App\Core\SaaS\Enums\Feature;
use App\Core\SaaS\Enums\Quota;
use App\Core\SaaS\Enums\SubscriptionStatus;
use App\Core\SaaS\Models\Plan;
use App\Core\SaaS\Models\SaasInvoice;
use App\Core\SaaS\Services\Entitlements;
use App\Core\SaaS\Services\SubscriptionService;
use App\Core\Tenancy\Models\Tenant;
use App\Core\Tenancy\TenantResolver;
use App\Models\User;
use App\Modules\Events\Models\Event;
use App\Modules\Marketing\Models\Campaign;
use App\Modules\Marketing\Models\EmailSubscriber;
use Database\Seeders\SystemSeeder;
use Illuminate\Support\Facades\Artisan;

beforeEach(function () {
    $this->seed(SystemSeeder::class);
});

function plan(string $slug): Plan
{
    return Plan::query()->where('slug', $slug)->firstOrFail();
}

function subscribe(Tenant $tenant, string $slug, int $trialDays = 0): void
{
    app(SubscriptionService::class)->subscribe($tenant, plan($slug), $trialDays);
}

function superAdmin(): User
{
    $admin = User::factory()->create();
    $admin->forceFill(['is_super_admin' => true])->save();

    return $admin;
}

/* ------------------------------ Droits du plan ----------------------------- */

it('donne un accès complet sans quota aux agences historiques sans abonnement', function () {
    [, $tenant] = actingAsTenantOwner();
    $entitlements = app(Entitlements::class);

    expect($entitlements->features($tenant))->toBe(Feature::values())
        ->and($entitlements->limit(Quota::Users, $tenant))->toBeNull()
        ->and($entitlements->limit(Quota::EventsPerMonth, $tenant))->toBeNull()
        // L'IA a un coût réel : plafond par défaut même sans abonnement.
        ->and($entitlements->limit(Quota::AiRequestsPerDay, $tenant))->toBe(20);

    $this->get('/marketing/campaigns')->assertOk();
});

it('bloque les modules non inclus dans le plan et les masque de la navigation', function () {
    [, $tenant] = actingAsTenantOwner();
    subscribe($tenant, 'starter'); // finance seule

    $this->get('/marketing/campaigns')
        ->assertRedirect('/dashboard')
        ->assertSessionHas('inertia.flash_data.toast.type', 'warning');
    $this->get('/automation')->assertRedirect('/dashboard');
    $this->get('/ai/proposal')->assertRedirect('/dashboard');
    $this->get('/finance/quotes')->assertOk();

    $this->get('/dashboard')->assertInertia(fn ($page) => $page->where('auth.features', ['finance']));
});

it('n\'exécute pas les automatisations d\'une agence sans le module', function () {
    [, $tenant] = actingAsTenantOwner();
    subscribe($tenant, 'starter');

    expect(app(Entitlements::class)->hasFeature(Feature::Automation))->toBeFalse();
});

/* --------------------------------- Quotas --------------------------------- */

it('applique le quota d\'événements mensuels, archives comprises', function () {
    [, $tenant] = actingAsTenantOwner();
    subscribe($tenant, 'starter'); // 5 événements / mois

    Event::factory()->count(4)->create();
    Event::factory()->create()->delete(); // archivé : compte quand même

    $this->post('/events', ['title' => 'Sixième événement'])
        ->assertRedirect()
        ->assertSessionHas('inertia.flash_data.toast.type', 'error');

    expect(Event::query()->withTrashed()->count())->toBe(5);
});

it('applique le quota d\'utilisateurs avant toute création de compte', function () {
    [, $tenant] = actingAsTenantOwner();
    subscribe($tenant, 'starter'); // 3 utilisateurs
    tenantMemberWithRole($tenant, 'Commercial');
    tenantMemberWithRole($tenant, 'Commercial');

    $this->post('/team', [
        'name' => 'Quatrième', 'email' => 'quatrieme@agence.tn', 'password' => 'password123', 'role' => 'Commercial',
    ])->assertSessionHas('inertia.flash_data.toast.type', 'error');

    expect(User::query()->where('email', 'quatrieme@agence.tn')->exists())->toBeFalse()
        ->and($tenant->users()->count())->toBe(3);
});

it('refuse une campagne qui dépasserait le quota d\'emails du mois', function () {
    [, $tenant] = actingAsTenantOwner();
    subscribe($tenant, 'pro');
    plan('pro')->update(['limits' => [...plan('pro')->limits, 'emails_per_month' => 2]]);
    subscribe($tenant, 'pro'); // prix et limites relus

    foreach (['a@x.tn', 'b@x.tn', 'c@x.tn'] as $email) {
        EmailSubscriber::query()->create(['email' => $email]);
    }
    $this->post('/marketing/campaigns', ['name' => 'Promo', 'subject' => 'Promo', 'body' => 'Bonjour'])->assertRedirect();
    $campaign = Campaign::query()->firstOrFail();

    $this->post("/marketing/campaigns/{$campaign->id}/send")
        ->assertSessionHas('inertia.flash_data.toast.type', 'error');

    expect($campaign->recipients()->count())->toBe(0);
});

/* --------------------------- Cycle d'abonnement --------------------------- */

it('facture immédiatement un plan payant sans essai (TVA + timbre, bcmath)', function () {
    [, $tenant] = actingAsTenantOwner();
    subscribe($tenant, 'pro');

    $invoice = SaasInvoice::query()->where('tenant_id', $tenant->id)->sole();

    expect($invoice->number)->toBe('FS-'.now()->year.'-0001')
        ->and((string) $invoice->amount)->toBe('99.000')
        ->and((string) $invoice->tax_amount)->toBe('18.810')
        ->and((string) $invoice->stamp_duty)->toBe('1.000')
        ->and((string) $invoice->total)->toBe('118.810')
        ->and($tenant->currentSubscription()?->status)->toBe(SubscriptionStatus::Active);
});

it('ne facture pas pendant l\'essai puis replie sur le plan gratuit à son terme', function () {
    [, $tenant] = actingAsTenantOwner();
    subscribe($tenant, 'pro', 14);

    expect(SaasInvoice::query()->count())->toBe(0)
        ->and($tenant->currentSubscription()?->status)->toBe(SubscriptionStatus::Trialing);

    $this->travel(15)->days();
    Artisan::call('saas:billing');

    $current = $tenant->currentSubscription();
    expect($current?->plan?->slug)->toBe('starter')
        ->and($current?->status)->toBe(SubscriptionStatus::Active)
        ->and(SaasInvoice::query()->count())->toBe(0)
        ->and($tenant->subscriptions()->where('status', SubscriptionStatus::Expired)->count())->toBe(1);
});

it('renouvelle chaque mois, passe en retard puis se régularise au paiement', function () {
    [, $tenant] = actingAsTenantOwner();
    subscribe($tenant, 'pro');
    $first = SaasInvoice::query()->sole();

    // Échéance de la 1re facture dépassée : retard.
    $this->travel(20)->days();
    Artisan::call('saas:billing');
    expect($tenant->currentSubscription()?->status)->toBe(SubscriptionStatus::PastDue);

    // Fin de période : renouvellement + nouvelle facture (idempotent).
    $this->travel(15)->days();
    Artisan::call('saas:billing');
    Artisan::call('saas:billing');
    expect(SaasInvoice::query()->count())->toBe(2);

    $subscriptions = app(SubscriptionService::class);
    foreach (SaasInvoice::query()->get() as $invoice) {
        $subscriptions->markInvoicePaid($invoice, today()->toDateString(), 'virement', 'VIR-1');
    }

    expect($tenant->currentSubscription()?->status)->toBe(SubscriptionStatus::Active)
        ->and($first->refresh()->status)->toBe(SaasInvoice::STATUS_PAID);
});

it('laisse la direction changer de plan et refuse un plan trop petit', function () {
    [$owner, $tenant] = actingAsTenantOwner();
    subscribe($tenant, 'pro', 14);
    tenantMemberWithRole($tenant, 'Commercial');
    tenantMemberWithRole($tenant, 'Commercial');
    tenantMemberWithRole($tenant, 'Commercial'); // 4 utilisateurs

    // Starter : 3 utilisateurs max → refusé.
    $this->post('/subscription/plan', ['plan_id' => plan('starter')->id])
        ->assertSessionHasErrors('plan_id');

    $this->post('/subscription/plan', ['plan_id' => plan('enterprise')->id])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($tenant->currentSubscription()?->plan?->slug)->toBe('enterprise')
        ->and(SaasInvoice::query()->where('tenant_id', $tenant->id)->count())->toBe(1);

    // Un rôle sans settings.manage ne voit pas l'abonnement.
    $commercial = tenantMemberWithRole($tenant, 'Commercial');
    $this->actingAs($commercial);
    session()->forget(TenantResolver::SESSION_KEY);
    $this->get('/subscription')->assertForbidden();
    $this->post('/subscription/plan', ['plan_id' => plan('pro')->id])->assertForbidden();
});

it('montre l\'abonnement, la consommation et les factures de l\'agence', function () {
    [, $tenant] = actingAsTenantOwner();
    subscribe($tenant, 'pro');

    $this->get('/subscription')->assertOk()->assertInertia(fn ($page) => $page
        ->component('subscription/Index')
        ->where('subscription.plan.slug', 'pro')
        ->has('quotas', 4)
        ->has('invoices', 1)
        ->has('plans', 3));
});

it('isole les factures SaaS entre agences', function () {
    [, $tenantA] = actingAsTenantOwner();
    subscribe($tenantA, 'pro');
    $invoiceA = SaasInvoice::query()->sole();

    $this->get("/subscription/invoices/{$invoiceA->id}/pdf")->assertOk()
        ->assertHeader('content-type', 'application/pdf');

    // Propriétaire d'une autre agence : invisible.
    actingAsTenantOwner();
    session()->forget(TenantResolver::SESSION_KEY);
    $this->get("/subscription/invoices/{$invoiceA->id}/pdf")->assertNotFound();
});

/* ------------------------------- Super Admin ------------------------------ */

it('réserve la plateforme au Super Admin', function () {
    actingAsTenantOwner();

    $this->get('/saas/plans')->assertForbidden();
    $this->get('/saas/invoices')->assertForbidden();
});

it('permet au Super Admin de gérer plans, abonnements et encaissements', function () {
    $tenant = Tenant::factory()->create();
    $this->actingAs(superAdmin());

    $this->get('/saas')->assertOk()->assertInertia(fn ($page) => $page->component('saas/Dashboard')->has('health'));

    // Nouveau plan
    $this->post('/saas/plans', [
        'name' => 'Événementiel+', 'slug' => 'evenementiel-plus', 'price' => '149.5', 'trial_days' => 7,
        'features' => ['finance', 'ai'], 'limits' => ['users' => 8, 'events_per_month' => '', 'ai_requests_per_day' => 30, 'emails_per_month' => null],
        'is_active' => true,
    ])->assertSessionHasNoErrors();
    $custom = plan('evenementiel-plus');
    expect((string) $custom->price)->toBe('149.500')
        ->and($custom->limit(Quota::EventsPerMonth))->toBeNull()
        ->and($custom->features)->toBe(['finance', 'ai']);

    // Abonnement de l'agence, puis essai prolongé
    $this->post("/saas/tenants/{$tenant->id}/plan", ['plan_id' => $custom->id, 'trial_days' => 7])->assertSessionHasNoErrors();
    $this->post("/saas/tenants/{$tenant->id}/trial", ['days' => 10])->assertSessionHasNoErrors();
    expect($tenant->currentSubscription()?->trial_ends_at?->toDateString())->toBe(now()->addDays(17)->toDateString());

    // Passage au payant + encaissement
    $this->post("/saas/tenants/{$tenant->id}/plan", ['plan_id' => plan('pro')->id])->assertSessionHasNoErrors();
    $invoice = SaasInvoice::query()->sole();
    $this->post("/saas/invoices/{$invoice->id}/pay", [
        'paid_at' => today()->toDateString(), 'payment_method' => 'virement', 'payment_reference' => 'VIR-42',
    ])->assertSessionHasNoErrors();
    expect($invoice->refresh()->status)->toBe(SaasInvoice::STATUS_PAID);

    $this->get("/saas/tenants/{$tenant->id}")->assertOk()->assertInertia(fn ($page) => $page
        ->component('saas/TenantShow')
        ->where('subscription.plan.slug', 'pro')
        ->has('invoices', 1)
        ->has('activity'));
    $this->get('/saas/invoices?status=paid')->assertOk()->assertInertia(fn ($page) => $page->has('invoices.data', 1));
});

/* -------------------------------- Onboarding ------------------------------ */

it('crée l\'agence d\'un compte sans agence avec l\'essai du plan d\'inscription', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $this->get('/onboarding')->assertOk()->assertInertia(fn ($page) => $page->component('onboarding/CreateAgency'));
    $this->post('/onboarding', ['name' => 'Agence Sousse'])->assertRedirect('/dashboard');

    $tenant = $user->tenants()->sole();
    expect($tenant->name)->toBe('Agence Sousse')
        ->and($tenant->currentSubscription()?->status)->toBe(SubscriptionStatus::Trialing);

    $this->get('/dashboard')->assertOk()
        ->assertInertia(fn ($page) => $page->has('onboarding')->where('subscriptionNotice', null));

    // Une seule agence par onboarding.
    $this->post('/onboarding', ['name' => 'Deuxième'])->assertForbidden();
});

it('affiche les messages de succès des contrôleurs en toast', function () {
    actingAsTenantOwner();

    $this->post('/crm/clients', ['type' => 'company', 'name' => 'Client toast', 'status' => 'active'])->assertRedirect();

    $this->get('/crm/clients')->assertInertia(fn ($page) => $page->hasFlash('toast.type', 'success'));
});

it('masque la liste « Bien démarrer » sur demande', function () {
    actingAsTenantOwner();

    $this->get('/dashboard')->assertInertia(fn ($page) => $page->whereNot('onboarding', null));
    $this->post('/onboarding/dismiss')->assertRedirect();
    $this->get('/dashboard')->assertInertia(fn ($page) => $page->where('onboarding', null));
});

it('prévient la direction de la fin prochaine de l\'essai', function () {
    [, $tenant] = actingAsTenantOwner();
    subscribe($tenant, 'pro', 3);

    $this->get('/dashboard')->assertInertia(fn ($page) => $page->where('subscriptionNotice.type', 'warning'));
});
