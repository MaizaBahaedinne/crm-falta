<?php

declare(strict_types=1);

namespace App\Core\SaaS\Http\Controllers;

use App\Core\SaaS\Models\SaasInvoice;
use App\Core\SaaS\Services\SubscriptionService;
use App\Core\SaaS\Support\SaasPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/**
 * Suivi des paiements SaaS (CDC §21) : factures de la plateforme,
 * encaissements (virement, chèque, espèces…) et annulations.
 */
class SaasInvoicesController
{
    public function index(Request $request): Response
    {
        $status = $request->string('status')->toString();

        $query = SaasInvoice::query()->with('tenant:id,name')->latest('issued_at')->latest('id');

        match ($status) {
            'overdue' => $query->where('status', SaasInvoice::STATUS_ISSUED)->whereDate('due_at', '<', today()),
            SaasInvoice::STATUS_ISSUED, SaasInvoice::STATUS_PAID, SaasInvoice::STATUS_VOID => $query->where('status', $status),
            default => null,
        };

        return Inertia::render('saas/Invoices', [
            'invoices' => $query->paginate(30)->withQueryString()
                ->through(fn (SaasInvoice $invoice): array => SaasPresenter::invoice($invoice)),
            'filters' => ['status' => $status],
        ]);
    }

    public function markPaid(Request $request, SaasInvoice $invoice, SubscriptionService $subscriptions): RedirectResponse
    {
        if ($invoice->status !== SaasInvoice::STATUS_ISSUED) {
            throw ValidationException::withMessages(['paid_at' => 'Seule une facture à payer peut être encaissée.']);
        }

        $validated = $request->validate([
            'paid_at' => ['required', 'date', 'before_or_equal:today'],
            'payment_method' => ['required', 'string', 'in:virement,cheque,especes,carte,autre'],
            'payment_reference' => ['nullable', 'string', 'max:100'],
        ]);

        $subscriptions->markInvoicePaid($invoice, $validated['paid_at'], $validated['payment_method'], $validated['payment_reference'] ?? null);

        return back()->with('success', "Facture {$invoice->number} encaissée.");
    }

    public function void(SaasInvoice $invoice, SubscriptionService $subscriptions): RedirectResponse
    {
        if ($invoice->status !== SaasInvoice::STATUS_ISSUED) {
            throw ValidationException::withMessages(['status' => 'Seule une facture à payer peut être annulée.']);
        }

        $subscriptions->voidInvoice($invoice);

        return back()->with('success', "Facture {$invoice->number} annulée.");
    }

    public function pdf(SaasInvoice $invoice): HttpResponse
    {
        return SubscriptionController::pdf($invoice);
    }
}
