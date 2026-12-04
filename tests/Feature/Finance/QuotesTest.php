<?php

declare(strict_types=1);

use App\Core\Tenancy\TenantResolver;
use App\Modules\CRM\Models\Client;
use App\Modules\Finance\Enums\QuoteStatus;
use App\Modules\Finance\Models\Quote;

it('crée un devis avec des totaux exacts (CDC §20-4)', function () {
    actingAsTenantOwner();
    $client = Client::factory()->create();

    $this->post('/finance/quotes', [
        'client_id' => $client->id,
        'currency' => 'TND',
        'tax_rate' => 19,
        'discount_amount' => 500,
        'items' => [
            ['label' => 'Olympiades 150 pax', 'quantity' => 150, 'unit_price' => 85.5],
            ['label' => 'Transport', 'quantity' => 2, 'unit_price' => 1200],
        ],
    ])->assertRedirect()->assertSessionDoesntHaveErrors();

    $quote = Quote::query()->firstOrFail();
    // 150 × 85,500 = 12 825 ; + 2 × 1 200 = 15 225 ; − 500 = 14 725 ;
    // TVA 19 % = 2 797,750 ; TTC = 17 522,750
    expect($quote->reference)->toBe('DV-'.now()->year.'-0001')
        ->and($quote->subtotal)->toBe('15225.000')
        ->and($quote->tax_amount)->toBe('2797.750')
        ->and($quote->total)->toBe('17522.750')
        ->and($quote->items)->toHaveCount(2);
});

it('fige le devis à l\'acceptation et exige quotes.approve', function () {
    [, $tenant] = actingAsTenantOwner();
    $quote = Quote::factory()->create();
    $quote->items()->create(['label' => 'Prestation', 'quantity' => '1', 'unit_price' => '1000', 'line_total' => '1000', 'position' => 0]);
    $quote->forceFill(['subtotal' => '1000.000', 'tax_amount' => '190.000', 'total' => '1190.000'])->save();

    // Envoi
    $this->patch("/finance/quotes/{$quote->id}/status", ['status' => 'sent'])->assertSessionDoesntHaveErrors();

    // Un Commercial (sans quotes.approve) ne peut pas accepter
    $commercial = tenantMemberWithRole($tenant, 'Commercial');
    $this->actingAs($commercial);
    session()->forget(TenantResolver::SESSION_KEY);
    $this->patch("/finance/quotes/{$quote->id}/status", ['status' => 'accepted'])->assertForbidden();

    // Le Responsable financier peut
    $finance = tenantMemberWithRole($tenant, 'Responsable financier');
    $this->actingAs($finance);
    session()->forget(TenantResolver::SESSION_KEY);
    $this->patch("/finance/quotes/{$quote->id}/status", ['status' => 'accepted'])
        ->assertRedirect()->assertSessionDoesntHaveErrors();

    $quote->refresh();
    expect($quote->status)->toBe(QuoteStatus::Accepted)
        ->and($quote->accepted_snapshot)->not->toBeNull()
        ->and($quote->accepted_snapshot['total'])->toBe('1190.000')
        ->and($quote->accepted_snapshot['items'])->toHaveCount(1);

    // Un devis accepté ne se modifie plus
    $this->actingAs($finance);
    $this->put("/finance/quotes/{$quote->id}", [
        'client_id' => $quote->client_id,
        'currency' => 'TND',
        'tax_rate' => 19,
        'items' => [['label' => 'Modif interdite', 'quantity' => 1, 'unit_price' => 1]],
    ])->assertSessionHasErrors('status');
});

it('crée une nouvelle version d\'un devis avec ses lignes', function () {
    actingAsTenantOwner();
    $quote = Quote::factory()->create();
    $quote->items()->create(['label' => 'Ligne A', 'quantity' => '2', 'unit_price' => '500', 'line_total' => '1000', 'position' => 0]);
    $quote->forceFill(['status' => QuoteStatus::Sent, 'subtotal' => '1000.000', 'total' => '1190.000'])->save();

    $this->post("/finance/quotes/{$quote->id}/version")->assertRedirect();

    $v2 = Quote::query()->where('parent_quote_id', $quote->id)->firstOrFail();
    expect($v2->version)->toBe(2)
        ->and($v2->status)->toBe(QuoteStatus::Draft)
        ->and($v2->items()->count())->toBe(1)
        ->and($v2->reference)->not->toBe($quote->reference);
});

it('enregistre le taux de change pour un devis en devise étrangère (CDC §9.3)', function () {
    actingAsTenantOwner();
    $client = Client::factory()->create();

    // Sans taux : refusé
    $this->post('/finance/quotes', [
        'client_id' => $client->id,
        'currency' => 'EUR',
        'tax_rate' => 0,
        'items' => [['label' => 'x', 'quantity' => 1, 'unit_price' => 100]],
    ])->assertSessionHasErrors('exchange_rate');

    // Avec taux : historisé sur le document
    $this->post('/finance/quotes', [
        'client_id' => $client->id,
        'currency' => 'EUR',
        'exchange_rate' => 3.42,
        'tax_rate' => 0,
        'items' => [['label' => 'x', 'quantity' => 1, 'unit_price' => 100]],
    ])->assertSessionDoesntHaveErrors();

    expect(Quote::query()->latest('id')->firstOrFail()->exchange_rate)->toBe('3.42000000');
});

it('isole les devis entre tenants et refuse un client étranger', function () {
    actingAsTenantOwner();
    $quoteA = Quote::factory()->create();
    $clientA = $quoteA->client;

    actingAsTenantOwner();
    session()->forget(TenantResolver::SESSION_KEY);

    $this->get("/finance/quotes/{$quoteA->id}")->assertNotFound();
    $this->post('/finance/quotes', [
        'client_id' => $clientA->id,
        'currency' => 'TND',
        'tax_rate' => 19,
        'items' => [['label' => 'x', 'quantity' => 1, 'unit_price' => 1]],
    ])->assertSessionHasErrors('client_id');
});

it('génère le PDF d\'un devis', function () {
    actingAsTenantOwner();
    $quote = Quote::factory()->create();
    $quote->items()->create(['label' => 'Prestation', 'quantity' => '1', 'unit_price' => '100', 'line_total' => '100', 'position' => 0]);

    $response = $this->get("/finance/quotes/{$quote->id}/pdf");
    $response->assertOk();
    expect($response->headers->get('content-type'))->toContain('application/pdf');
});
