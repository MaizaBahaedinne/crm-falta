<?php

declare(strict_types=1);

use App\Core\Tenancy\TenantContext;
use App\Core\Tenancy\TenantResolver;
use App\Modules\CRM\Models\Client;
use App\Modules\CRM\Models\Lead;
use App\Modules\Marketing\Enums\CampaignStatus;
use App\Modules\Marketing\Jobs\SendCampaignJob;
use App\Modules\Marketing\Mail\CampaignMail;
use App\Modules\Marketing\Models\Campaign;
use App\Modules\Marketing\Models\CampaignRecipient;
use App\Modules\Marketing\Models\EmailSubscriber;
use Illuminate\Support\Facades\Mail;

it('synchronise l\'audience depuis les clients et prospects sans doublons', function () {
    actingAsTenantOwner();
    Client::factory()->create(['email' => 'shared@acme.tn', 'name' => 'ACME']);
    Lead::factory()->create(['email' => 'shared@acme.tn']); // même email → dédupliqué
    Lead::factory()->create(['email' => 'lead@acme.tn']);
    Client::factory()->create(['email' => null]);

    $this->post('/marketing/subscribers/sync')->assertRedirect();

    expect(EmailSubscriber::query()->count())->toBe(2);

    // Re-sync : rien de nouveau
    $this->post('/marketing/subscribers/sync');
    expect(EmailSubscriber::query()->count())->toBe(2);
});

it('envoie une campagne aux abonnés actifs uniquement, avec compteurs et idempotence', function () {
    Mail::fake();
    actingAsTenantOwner();

    $active1 = EmailSubscriber::query()->create(['email' => 'a@x.tn', 'name' => 'Ali']);
    $active2 = EmailSubscriber::query()->create(['email' => 'b@x.tn']);
    $out = EmailSubscriber::query()->create(['email' => 'out@x.tn']);
    $out->forceFill(['unsubscribed_at' => now()])->save();

    $this->post('/marketing/campaigns', [
        'name' => 'Newsletter décembre',
        'subject' => 'Nos nouveautés',
        'body' => '<p>Bonjour {{name}}</p>',
    ])->assertRedirect();

    $campaign = Campaign::query()->firstOrFail();
    expect($campaign->status)->toBe(CampaignStatus::Draft);

    $this->post("/marketing/campaigns/{$campaign->id}/send")->assertRedirect();

    $campaign->refresh();
    expect($campaign->status)->toBe(CampaignStatus::Sent)
        ->and($campaign->total_count)->toBe(2) // le désinscrit n'est pas inclus
        ->and($campaign->sent_count)->toBe(2)
        ->and($campaign->failed_count)->toBe(0);

    Mail::assertSent(CampaignMail::class, 2);
    Mail::assertNotSent(CampaignMail::class, fn (CampaignMail $mail) => $mail->subscriber->email === 'out@x.tn');

    // Ré-envoi impossible (statut sent)
    $this->post("/marketing/campaigns/{$campaign->id}/send")->assertSessionHasErrors('status');
});

it('refuse l\'envoi sans abonné actif', function () {
    actingAsTenantOwner();
    $campaign = Campaign::query()->create(['name' => 'Vide', 'subject' => 's', 'body' => 'b']);

    $this->post("/marketing/campaigns/{$campaign->id}/send")->assertSessionHasErrors('status');
});

it('désinscrit publiquement via le lien token sans authentification', function () {
    actingAsTenantOwner();
    $subscriber = EmailSubscriber::query()->create(['email' => 'p@x.tn']);
    $token = $subscriber->token;

    auth()->logout();
    app(TenantContext::class)->forget();

    // Mauvais token → 404
    $this->get("/unsubscribe/{$subscriber->id}/mauvais-token")->assertNotFound();

    $this->get("/unsubscribe/{$subscriber->id}/{$token}")->assertOk();

    expect($subscriber->refresh()->unsubscribed_at)->not->toBeNull();
});

it('lance les campagnes programmées à échéance via la commande planifiée', function () {
    Mail::fake();
    actingAsTenantOwner();
    EmailSubscriber::query()->create(['email' => 'a@x.tn']);

    $this->post('/marketing/campaigns', [
        'name' => 'Programmée',
        'subject' => 's',
        'body' => 'b',
        'scheduled_at' => now()->addMinutes(10)->format('Y-m-d H:i:s'),
    ]);

    $campaign = Campaign::query()->firstOrFail();
    expect($campaign->status)->toBe(CampaignStatus::Scheduled);

    // Pas encore due
    $this->artisan('campaigns:dispatch-due');
    expect($campaign->refresh()->status)->toBe(CampaignStatus::Scheduled);

    // Due
    $this->travel(15)->minutes();
    $this->artisan('campaigns:dispatch-due');
    expect($campaign->refresh()->status)->toBe(CampaignStatus::Sent);
    Mail::assertSent(CampaignMail::class, 1);
});

it('exige marketing.manage et isole les tenants', function () {
    [, $tenant] = actingAsTenantOwner();
    $campaignA = Campaign::query()->create(['name' => 'A', 'subject' => 's', 'body' => 'b']);

    // Un Commercial n'a pas marketing.manage
    $commercial = tenantMemberWithRole($tenant, 'Commercial');
    $this->actingAs($commercial);
    session()->forget(TenantResolver::SESSION_KEY);
    $this->get('/marketing/campaigns')->assertForbidden();

    // Tenant B ne voit pas la campagne de A
    actingAsTenantOwner();
    session()->forget(TenantResolver::SESSION_KEY);
    $this->get("/marketing/campaigns/{$campaignA->id}")->assertNotFound();
});

it('marque skipped les abonnés désinscrits entre la préparation et l\'envoi', function () {
    Mail::fake();
    actingAsTenantOwner();

    $subscriber = EmailSubscriber::query()->create(['email' => 'late@x.tn']);
    $campaign = Campaign::query()->create(['name' => 'C', 'subject' => 's', 'body' => 'b']);

    // Préparation manuelle (recipient pending) puis désinscription AVANT le job
    CampaignRecipient::query()->create([
        'campaign_id' => $campaign->id,
        'subscriber_id' => $subscriber->id,
        'email' => $subscriber->email,
    ]);
    $campaign->forceFill(['status' => CampaignStatus::Sending, 'total_count' => 1])->save();
    $subscriber->forceFill(['unsubscribed_at' => now()])->save();

    (new SendCampaignJob($campaign->id))->handle();

    Mail::assertNothingSent();
    expect($campaign->refresh()->sent_count)->toBe(0)
        ->and($campaign->recipients()->first()->status)->toBe(CampaignRecipient::STATUS_SKIPPED);
});
