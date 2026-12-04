<?php

declare(strict_types=1);

namespace App\Modules\Finance\Actions;

use App\Core\Shared\Money;
use App\Models\User;
use App\Modules\Finance\Enums\InvoiceStatus;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Finance\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Enregistre un paiement (CDC §9.2, test prioritaire §20-5) :
 * transactionnel, met à jour le montant payé et le statut de la facture
 * (partiellement payée / payée). Refuse tout dépassement du solde.
 */
class RecordPaymentAction
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(Invoice $invoice, array $data, User $actor): Payment
    {
        if (! $invoice->status->acceptsPayments()) {
            throw ValidationException::withMessages([
                'amount' => "Cette facture ({$invoice->status->label()}) n'accepte pas de paiement.",
            ]);
        }

        $amount = Money::of($data['amount']);

        if (bccomp($amount, '0', 3) <= 0) {
            throw ValidationException::withMessages(['amount' => 'Le montant doit être positif.']);
        }

        if (bccomp($amount, $invoice->balance(), 3) > 0) {
            throw ValidationException::withMessages([
                'amount' => "Le montant dépasse le solde restant ({$invoice->balance()} {$invoice->currency}).",
            ]);
        }

        return DB::transaction(function () use ($invoice, $data, $amount, $actor): Payment {
            $payment = $invoice->payments()->create([
                'amount' => $amount,
                'method' => $data['method'] ?? null,
                'reference' => $data['reference'] ?? null,
                'paid_at' => $data['paid_at'],
                'notes' => $data['notes'] ?? null,
            ]);

            $paid = bcadd($invoice->paid_amount, $amount, 3);
            $status = bccomp($paid, $invoice->total, 3) >= 0
                ? InvoiceStatus::Paid
                : InvoiceStatus::PartiallyPaid;

            $invoice->forceFill(['paid_amount' => $paid, 'status' => $status])->save();

            activity()
                ->performedOn($invoice)
                ->causedBy($actor)
                ->withProperties(['amount' => $amount, 'balance' => $invoice->balance()])
                ->event('payment_recorded')
                ->log("Paiement de {$amount} {$invoice->currency} sur {$invoice->reference}");

            return $payment;
        });
    }
}
