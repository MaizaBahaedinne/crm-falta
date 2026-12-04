<?php

declare(strict_types=1);

use App\Core\Tenancy\TenantContext;
use App\Core\Tenancy\TenantResolver;
use App\Modules\Finance\Actions\ConvertQuoteToInvoiceAction;
use App\Modules\Finance\Enums\InvoiceStatus;
use App\Modules\Finance\Enums\QuoteStatus;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Finance\Models\Quote;

function acceptedQuote(): Quote
{
    $quote = Quote::factory()->create();
    $quote->items()->create(['label' => 'Prestation', 'quantity' => '1', 'unit_price' => '10000', 'line_total' => '10000', 'position' => 0]);
    $quote->forceFill([
        'status' => QuoteStatus::Accepted,
        'subtotal' => '10000.000',
        'tax_amount' => '1900.000',
        'total' => '11900.000',
    ])->save();

    return $quote;
}

it('facture un devis accepté avec le préfixe configurable du tenant (CDC §9.2)', function () {
    [, $tenant] = actingAsTenantOwner();
    $tenant->update(['settings' => ['invoice_prefix' => 'FALTA']]);

    $quote = acceptedQuote();

    $this->post("/finance/quotes/{$quote->id}/invoice")->assertRedirect();

    $invoice = Invoice::query()->firstOrFail();
    expect($invoice->reference)->toBe('FALTA-'.now()->year.'-0001')
        ->and($invoice->status)->toBe(InvoiceStatus::Draft)
        ->and($invoice->total)->toBe('11900.000')
        ->and($invoice->items()->count())->toBe(1)
        ->and($invoice->quote_id)->toBe($quote->id);
});

it('refuse de facturer un devis non accepté', function () {
    actingAsTenantOwner();
    $quote = Quote::factory()->create(); // draft

    $this->post("/finance/quotes/{$quote->id}/invoice")->assertSessionHasErrors('status');
});

it('un paiement partiel met à jour le solde et le statut (CDC §20-5)', function () {
    actingAsTenantOwner();
    $quote = acceptedQuote();
    $this->post("/finance/quotes/{$quote->id}/invoice");
    $invoice = Invoice::query()->firstOrFail();

    // Paiement refusé sur un brouillon
    $this->post("/finance/invoices/{$invoice->id}/payments", [
        'amount' => 1000, 'paid_at' => now()->toDateString(),
    ])->assertSessionHasErrors('amount');

    // Émission puis acompte de 5 000
    $this->patch("/finance/invoices/{$invoice->id}/issue", ['due_date' => now()->addMonth()->toDateString()]);
    $this->post("/finance/invoices/{$invoice->id}/payments", [
        'amount' => 5000, 'method' => 'virement', 'paid_at' => now()->toDateString(),
    ])->assertSessionDoesntHaveErrors();

    $invoice->refresh();
    expect($invoice->status)->toBe(InvoiceStatus::PartiallyPaid)
        ->and($invoice->paid_amount)->toBe('5000.000')
        ->and($invoice->balance())->toBe('6900.000');

    // Dépassement du solde refusé
    $this->post("/finance/invoices/{$invoice->id}/payments", [
        'amount' => 10000, 'paid_at' => now()->toDateString(),
    ])->assertSessionHasErrors('amount');

    // Solde exact → payée
    $this->post("/finance/invoices/{$invoice->id}/payments", [
        'amount' => 6900, 'paid_at' => now()->toDateString(),
    ])->assertSessionDoesntHaveErrors();

    $invoice->refresh();
    expect($invoice->status)->toBe(InvoiceStatus::Paid)
        ->and($invoice->balance())->toBe('0.000')
        ->and($invoice->payments()->count())->toBe(2);
});

it('exige la permission payments.record pour encaisser', function () {
    [, $tenant] = actingAsTenantOwner();
    $quote = acceptedQuote();
    $this->post("/finance/quotes/{$quote->id}/invoice");
    $invoice = Invoice::query()->firstOrFail();
    $this->patch("/finance/invoices/{$invoice->id}/issue");

    // Chef de projet : pas de payments.record
    $cdp = tenantMemberWithRole($tenant, 'Chef de projet événementiel');
    $this->actingAs($cdp);
    session()->forget(TenantResolver::SESSION_KEY);

    $this->post("/finance/invoices/{$invoice->id}/payments", [
        'amount' => 100, 'paid_at' => now()->toDateString(),
    ])->assertForbidden();
});

it('crée un avoir inversé lié à la facture (CDC §9.2)', function () {
    actingAsTenantOwner();
    $quote = acceptedQuote();
    $this->post("/finance/quotes/{$quote->id}/invoice");
    $invoice = Invoice::query()->firstOrFail();
    $this->patch("/finance/invoices/{$invoice->id}/issue");

    $this->post("/finance/invoices/{$invoice->id}/credit-note")->assertRedirect();

    $credit = Invoice::query()->where('type', Invoice::TYPE_CREDIT_NOTE)->firstOrFail();
    expect($credit->parent_invoice_id)->toBe($invoice->id)
        ->and($credit->total)->toBe('-11900.000')
        ->and($credit->reference)->toStartWith('AV-');
});

it('isole les factures entre tenants', function () {
    actingAsTenantOwner();
    $quote = acceptedQuote();
    app(ConvertQuoteToInvoiceAction::class)->execute($quote);
    $invoiceA = Invoice::query()->firstOrFail();

    actingAsTenantOwner();
    session()->forget(TenantResolver::SESSION_KEY);
    app(TenantContext::class)->forget();
    // Recharge le contexte du tenant B via une requête
    $this->get('/dashboard');

    $this->get("/finance/invoices/{$invoiceA->id}")->assertNotFound();
    $this->post("/finance/invoices/{$invoiceA->id}/payments", [
        'amount' => 1, 'paid_at' => now()->toDateString(),
    ])->assertNotFound();
});
