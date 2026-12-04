<?php

declare(strict_types=1);

namespace App\Modules\Finance\Actions;

use App\Models\User;
use App\Modules\Finance\Enums\InvoiceStatus;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Finance\Services\DocumentReferenceGenerator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Avoir (CDC §9.2) : document inverse lié à une facture émise — les
 * données financières ne se corrigent jamais par suppression.
 */
class CreateCreditNoteAction
{
    public function __construct(
        private readonly DocumentReferenceGenerator $references,
    ) {}

    public function execute(Invoice $invoice, User $actor): Invoice
    {
        if ($invoice->status === InvoiceStatus::Draft || $invoice->type === Invoice::TYPE_CREDIT_NOTE) {
            throw ValidationException::withMessages([
                'type' => 'Un avoir ne peut être créé que depuis une facture émise.',
            ]);
        }

        return DB::transaction(function () use ($invoice, $actor): Invoice {
            $credit = new Invoice([
                'client_id' => $invoice->client_id,
                'event_id' => $invoice->event_id,
                'quote_id' => $invoice->quote_id,
                'currency' => $invoice->currency,
                'exchange_rate' => $invoice->exchange_rate,
                'tax_rate' => $invoice->tax_rate,
                'issue_date' => now()->toDateString(),
            ]);
            $credit->forceFill([
                'type' => Invoice::TYPE_CREDIT_NOTE,
                'parent_invoice_id' => $invoice->id,
                'status' => InvoiceStatus::Issued,
            ]);

            $this->references->saveWithReference($credit, 'AV');

            foreach ($invoice->items as $item) {
                $credit->items()->create([
                    'label' => $item->label,
                    'description' => $item->description,
                    'quantity' => $item->quantity,
                    'unit_price' => bcmul($item->unit_price, '-1', 3),
                    'line_total' => bcmul($item->line_total, '-1', 3),
                    'position' => $item->position,
                ]);
            }

            $credit->forceFill([
                'subtotal' => bcmul($invoice->subtotal, '-1', 3),
                'tax_amount' => bcmul($invoice->tax_amount, '-1', 3),
                'total' => bcmul($invoice->total, '-1', 3),
                'discount_amount' => bcmul($invoice->discount_amount, '-1', 3),
            ])->save();

            activity()
                ->performedOn($invoice)
                ->causedBy($actor)
                ->withProperties(['credit_note' => $credit->reference])
                ->event('credit_note_created')
                ->log("Avoir {$credit->reference} créé pour {$invoice->reference}");

            return $credit->refresh();
        });
    }
}
