<?php

declare(strict_types=1);

use App\Core\Shared\Contracts\EventProfitabilityProvider;
use App\Core\Tenancy\TenantResolver;
use App\Modules\Events\Models\Event;
use App\Modules\Finance\Enums\InvoiceStatus;
use App\Modules\Finance\Models\Expense;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Vendors\Models\Vendor;

it('gère les dépenses engagées et payées, sans suppression des payées (CDC §17)', function () {
    actingAsTenantOwner();
    $event = Event::factory()->create();

    $this->post('/finance/expenses', [
        'label' => 'Location sono',
        'category' => 'Matériel',
        'amount' => 1500,
        'currency' => 'TND',
        'status' => 'committed',
        'event_id' => $event->id,
    ])->assertRedirect()->assertSessionDoesntHaveErrors();

    $expense = Expense::query()->firstOrFail();

    // Passage en payée
    $this->put("/finance/expenses/{$expense->id}", [
        'label' => 'Location sono', 'amount' => 1500, 'currency' => 'TND', 'status' => 'paid',
    ])->assertSessionDoesntHaveErrors();

    // Une dépense payée ne se supprime pas
    $this->delete("/finance/expenses/{$expense->id}")->assertStatus(422);
    expect(Expense::query()->count())->toBe(1);
});

it('calcule la rentabilité d\'un événement (CDC §9.4) avec conversion de devises', function () {
    actingAsTenantOwner();
    $event = Event::factory()->create(['estimated_budget' => '20000.000']);

    // Facture émise en TND : 10 000 HT
    $invoice = Invoice::factory()->create([
        'event_id' => $event->id,
        'subtotal' => '10000.000',
        'tax_amount' => '1900.000',
        'total' => '11900.000',
    ]);
    $invoice->forceFill(['status' => InvoiceStatus::Issued])->save();

    // Facture émise en EUR : 1 000 HT à 3,400 → 3 400 TND
    $invoiceEur = Invoice::factory()->create([
        'event_id' => $event->id,
        'currency' => 'EUR',
        'exchange_rate' => '3.4',
        'subtotal' => '1000.000',
        'tax_amount' => '0',
        'total' => '1000.000',
    ]);
    $invoiceEur->forceFill(['status' => InvoiceStatus::Issued])->save();

    // Encaissement partiel : 5 000 TND
    $invoice->payments()->create(['amount' => '5000.000', 'paid_at' => now()]);
    $invoice->forceFill(['paid_amount' => '5000.000', 'status' => InvoiceStatus::PartiallyPaid])->save();

    // Dépenses : 3 000 payée + 1 000 engagée
    Expense::query()->create(['event_id' => $event->id, 'label' => 'Traiteur', 'amount' => '3000', 'status' => 'paid']);
    Expense::query()->create(['event_id' => $event->id, 'label' => 'Transport', 'amount' => '1000', 'status' => 'committed']);

    // Prestataire : coût 500
    $vendor = Vendor::factory()->create();
    $event->vendors()->create(['vendor_id' => $vendor->id, 'cost' => '500']);

    $result = app(EventProfitabilityProvider::class)->forEvent($event);

    // CA HT = 10 000 + 3 400 = 13 400 ; coûts = 4 000 + 500 = 4 500
    // marge = 8 900 ; taux = 66,4 %
    expect($result['invoiced_ht'])->toBe('13400.000')
        ->and($result['collected'])->toBe('5000.000')
        ->and($result['expenses_committed'])->toBe('4000.000')
        ->and($result['expenses_paid'])->toBe('3000.000')
        ->and($result['vendor_costs'])->toBe('500.000')
        ->and($result['direct_costs'])->toBe('4500.000')
        ->and($result['gross_margin'])->toBe('8900.000')
        ->and($result['margin_rate'])->toBe('66.4');
});

it('cache la rentabilité aux rôles sans finance.view', function () {
    [, $tenant] = actingAsTenantOwner();
    $event = Event::factory()->create();

    $animateur = tenantMemberWithRole($tenant, 'Animateur');
    $this->actingAs($animateur);
    session()->forget(TenantResolver::SESSION_KEY);

    $this->get("/events/{$event->id}")
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('profitability', null));
});
