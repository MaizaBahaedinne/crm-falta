<?php

declare(strict_types=1);

namespace App\Modules\Finance\Actions;

use App\Core\Tenancy\TenantContext;
use App\Modules\Finance\Enums\QuoteStatus;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Finance\Models\Quote;
use App\Modules\Finance\Services\DocumentReferenceGenerator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Crée une facture brouillon depuis un devis accepté. Le préfixe de
 * numérotation est configurable par tenant (CDC §9.2) :
 * tenants.settings.invoice_prefix (défaut : FA).
 */
class ConvertQuoteToInvoiceAction
{
    public function __construct(private readonly DocumentReferenceGenerator $references) {}

    public function execute(Quote $quote): Invoice
    {
        if ($quote->status !== QuoteStatus::Accepted) {
            throw ValidationException::withMessages([
                'status' => 'Seul un devis accepté peut être facturé.',
            ]);
        }

        return DB::transaction(function () use ($quote): Invoice {
            $invoice = new Invoice([
                'client_id' => $quote->client_id,
                'event_id' => $quote->event_id,
                'quote_id' => $quote->id,
                'currency' => $quote->currency,
                'exchange_rate' => $quote->exchange_rate,
                'tax_rate' => $quote->tax_rate,
                'discount_amount' => $quote->discount_amount,
            ]);

            $this->references->saveWithReference($invoice, $this->invoicePrefix());

            foreach ($quote->items as $item) {
                $invoice->items()->create($item->only([
                    'label', 'description', 'quantity', 'unit_price', 'line_total', 'position',
                ]));
            }

            $invoice->forceFill([
                'subtotal' => $quote->subtotal,
                'tax_amount' => $quote->tax_amount,
                'total' => $quote->total,
            ])->save();

            return $invoice->refresh();
        });
    }

    public function invoicePrefix(): string
    {
        $settings = app(TenantContext::class)->tenant()->settings ?? [];

        return (string) ($settings['invoice_prefix'] ?? 'FA');
    }
}
