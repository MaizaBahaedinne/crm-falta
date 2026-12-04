<?php

declare(strict_types=1);

namespace App\Modules\Finance\Services;

use App\Core\Shared\Contracts\EventProfitabilityProvider;
use App\Modules\Events\Models\Event;
use App\Modules\Finance\Enums\InvoiceStatus;
use App\Modules\Finance\Models\Expense;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Finance\Models\Payment;
use Illuminate\Database\Eloquent\Model;

/**
 * Rentabilité d'un événement (CDC §9.4), tous montants convertis en TND
 * via le taux historisé sur chaque document :
 *   marge brute = CA HT facturé − coûts directs HT
 *   taux de marge = marge / CA HT × 100
 * Distinction stricte CA facturé / trésorerie encaissée, dépenses
 * engagées / payées.
 */
class ProfitabilityService implements EventProfitabilityProvider
{
    /**
     * @return array{
     *   invoiced_ht: string, collected: string,
     *   expenses_committed: string, expenses_paid: string,
     *   vendor_costs: string, direct_costs: string,
     *   estimated_margin: string|null, gross_margin: string, margin_rate: string|null
     * }
     */
    public function forEvent(Model $event): array
    {
        if (! $event instanceof Event) {
            throw new \InvalidArgumentException('ProfitabilityService attend un '.Event::class);
        }
        // CA HT facturé : factures émises/payées (avoirs inclus — négatifs)
        $invoices = Invoice::query()
            ->where('event_id', $event->id)
            ->whereNotIn('status', [InvoiceStatus::Draft, InvoiceStatus::Cancelled])
            ->get(['id', 'subtotal', 'discount_amount', 'exchange_rate']);

        $invoicedHt = '0.000';
        foreach ($invoices as $invoice) {
            $ht = bcsub($invoice->subtotal, $invoice->discount_amount, 3);
            $invoicedHt = bcadd($invoicedHt, bcmul($ht, $invoice->exchange_rate, 3), 3);
        }

        // Trésorerie encaissée (≠ CA facturé, CDC §9.4)
        $collected = '0.000';
        $payments = Payment::query()
            ->whereIn('invoice_id', $invoices->pluck('id'))
            ->get(['amount', 'invoice_id'])
            ->groupBy('invoice_id');
        foreach ($payments as $invoiceId => $group) {
            $paidInvoice = $invoices->firstWhere('id', $invoiceId);
            $rate = $paidInvoice !== null ? $paidInvoice->exchange_rate : '1';
            foreach ($group as $payment) {
                $collected = bcadd($collected, bcmul($payment->amount, $rate, 3), 3);
            }
        }

        // Dépenses (engagées = committed + paid ; payées = paid)
        $expensesCommitted = '0.000';
        $expensesPaid = '0.000';
        foreach (Expense::query()->where('event_id', $event->id)->get() as $expense) {
            $tnd = bcmul($expense->amount, $expense->exchange_rate, 3);
            $expensesCommitted = bcadd($expensesCommitted, $tnd, 3);
            if ($expense->status === Expense::STATUS_PAID) {
                $expensesPaid = bcadd($expensesPaid, $tnd, 3);
            }
        }

        // Coûts prestataires affectés à l'événement
        $vendorCosts = '0.000';
        foreach ($event->vendors()->whereNotNull('cost')->get() as $prestation) {
            if ($prestation->cost === null) {
                continue;
            }

            $vendorCosts = bcadd($vendorCosts, $prestation->cost, 3);
        }

        $directCosts = bcadd($expensesCommitted, $vendorCosts, 3);
        $grossMargin = bcsub($invoicedHt, $directCosts, 3);

        $marginRate = bccomp($invoicedHt, '0', 3) > 0
            ? bcdiv(bcmul($grossMargin, '100', 5), $invoicedHt, 1)
            : null;

        // Marge prévisionnelle : budget estimé − coûts directs connus
        $estimatedMargin = $event->estimated_budget !== null
            ? bcsub((string) $event->estimated_budget, $directCosts, 3)
            : null;

        return [
            'invoiced_ht' => $invoicedHt,
            'collected' => $collected,
            'expenses_committed' => $expensesCommitted,
            'expenses_paid' => $expensesPaid,
            'vendor_costs' => $vendorCosts,
            'direct_costs' => $directCosts,
            'estimated_margin' => $estimatedMargin,
            'gross_margin' => $grossMargin,
            'margin_rate' => $marginRate,
        ];
    }
}
