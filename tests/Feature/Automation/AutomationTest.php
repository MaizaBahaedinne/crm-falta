<?php

declare(strict_types=1);

use App\Core\Tenancy\TenantResolver;
use App\Modules\Automation\Models\AutomationRule;
use App\Modules\Automation\Models\AutomationRun;
use App\Modules\Automation\Models\Task;
use App\Modules\Automation\Notifications\AutomationNotification;
use App\Modules\Automation\Services\AutomationService;
use App\Modules\CRM\Models\Lead;
use App\Modules\Events\Enums\EventStatus;
use App\Modules\Events\Models\Event;
use App\Modules\Finance\Enums\InvoiceStatus;
use App\Modules\Finance\Enums\QuoteStatus;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Finance\Models\Quote;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;

it('déclenche une règle email à la création d\'un prospect avec placeholders', function () {
    Mail::fake();
    actingAsTenantOwner();

    $this->post('/automation/rules', [
        'name' => 'Bienvenue prospect',
        'trigger' => 'lead.created',
        'action' => [
            'type' => 'email',
            'params' => [
                'to' => 'client',
                'subject' => 'Bienvenue {{name}}',
                'body' => 'Bonjour {{name}}, merci pour votre demande.',
            ],
        ],
    ])->assertRedirect()->assertSessionDoesntHaveErrors();

    $lead = Lead::factory()->create(['name' => 'Sami', 'email' => 'sami@x.tn']);

    $run = AutomationRun::query()->firstOrFail();
    expect($run->status)->toBe(AutomationRun::STATUS_SUCCESS)
        ->and($run->subject_id)->toBe($lead->id)
        ->and($run->output)->toContain('sami@x.tn');

    Mail::assertSentCount(1);
});

it('crée une tâche assignée au responsable quand un devis est accepté', function () {
    [$owner] = actingAsTenantOwner();

    AutomationRule::query()->create([
        'name' => 'Préparer l\'événement',
        'trigger' => 'quote.accepted',
        'action' => ['type' => 'task', 'params' => ['title' => 'Lancer la préparation — {{label}}', 'due_in_days' => 3]],
    ]);

    $quote = Quote::factory()->create();
    $quote->forceFill(['status' => QuoteStatus::Sent])->save();
    // Transition surveillée par l'observer :
    $quote->forceFill(['status' => QuoteStatus::Accepted])->save();

    $task = Task::query()->firstOrFail();
    expect($task->title)->toContain($quote->reference)
        ->and($task->due_date?->toDateString())->toBe(now()->addDays(3)->toDateString());
});

it('notifie le responsable (notification database)', function () {
    Notification::fake();
    [$owner] = actingAsTenantOwner();

    AutomationRule::query()->create([
        'name' => 'Alerte lead',
        'trigger' => 'lead.created',
        'action' => ['type' => 'notify', 'params' => ['message' => 'Nouveau prospect : {{label}}']],
    ]);

    Lead::factory()->create(['owner_id' => $owner->id, 'name' => 'Rim']);

    Notification::assertSentTo($owner, AutomationNotification::class);
});

it('ne redéclenche pas une règle pour le même sujet (dédoublonnage) et ignore les règles inactives', function () {
    Mail::fake();
    actingAsTenantOwner();

    $rule = AutomationRule::query()->create([
        'name' => 'R', 'trigger' => 'lead.created',
        'action' => ['type' => 'email', 'params' => ['to' => 'client', 'subject' => 's', 'body' => 'b']],
    ]);
    $inactive = AutomationRule::query()->create([
        'name' => 'Off', 'trigger' => 'lead.created', 'is_active' => false,
        'action' => ['type' => 'notify', 'params' => ['message' => 'm']],
    ]);

    $lead = Lead::factory()->create(['email' => 'x@x.tn']);
    expect(AutomationRun::query()->count())->toBe(1);

    // Re-fire manuel sur le même sujet → dédoublonné
    app(AutomationService::class)->fire('lead.created', $lead);
    expect(AutomationRun::query()->count())->toBe(1)
        ->and($inactive->runs()->count())->toBe(0);
});

it('détecte les factures en retard et les événements à J-7 via automation:scan', function () {
    Mail::fake();
    actingAsTenantOwner();

    AutomationRule::query()->create([
        'name' => 'Relance facture', 'trigger' => 'invoice.overdue',
        'action' => ['type' => 'email', 'params' => ['to' => 'custom', 'custom_email' => 'compta@falta.tn', 'subject' => 'Retard {{reference}}', 'body' => 'b']],
    ]);
    AutomationRule::query()->create([
        'name' => 'J-7', 'trigger' => 'event.upcoming',
        'action' => ['type' => 'notify', 'params' => ['message' => 'Événement imminent {{label}}']],
    ]);

    $invoice = Invoice::factory()->create([
        'due_date' => now()->subDays(5)->toDateString(),
    ]);
    $invoice->forceFill(['status' => InvoiceStatus::Issued])->save();

    Event::factory()->create([
        'starts_at' => now()->addDays(3),
        'status' => EventStatus::Confirme,
    ]);

    $this->artisan('automation:scan')->assertSuccessful();

    expect(AutomationRun::query()->where('trigger', 'invoice.overdue')->where('status', 'success')->count())->toBe(1)
        ->and(AutomationRun::query()->where('trigger', 'event.upcoming')->count())->toBe(1);

    // Second scan : dédoublonné, rien de nouveau
    $this->artisan('automation:scan');
    expect(AutomationRun::query()->count())->toBe(2);
});

it('réserve la gestion des règles à settings.manage et isole les tenants', function () {
    [, $tenant] = actingAsTenantOwner();
    $rule = AutomationRule::query()->create([
        'name' => 'A', 'trigger' => 'lead.created',
        'action' => ['type' => 'notify', 'params' => ['message' => 'm']],
    ]);

    $commercial = tenantMemberWithRole($tenant, 'Commercial');
    $this->actingAs($commercial);
    session()->forget(TenantResolver::SESSION_KEY);
    $this->get('/automation')->assertForbidden();

    actingAsTenantOwner();
    session()->forget(TenantResolver::SESSION_KEY);
    $this->delete("/automation/rules/{$rule->id}")->assertNotFound();
});
