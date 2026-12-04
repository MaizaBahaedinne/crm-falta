<?php

declare(strict_types=1);

namespace App\Modules\Finance\Http\Controllers;

use App\Core\Tenancy\TenantContext;
use App\Modules\Finance\Actions\CreateCreditNoteAction;
use App\Modules\Finance\Actions\RecordPaymentAction;
use App\Modules\Finance\Enums\InvoiceStatus;
use App\Modules\Finance\Models\Invoice;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class InvoicesController
{
    use AuthorizesRequests;

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Invoice::class);

        $invoices = Invoice::query()
            ->with('client:id,name')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->latest()
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Invoice $invoice) => [
                'id' => $invoice->id,
                'reference' => $invoice->reference,
                'type' => $invoice->type,
                'client' => $invoice->client?->name,
                'total' => $invoice->total,
                'paid_amount' => $invoice->paid_amount,
                'balance' => $invoice->balance(),
                'currency' => $invoice->currency,
                'status' => $invoice->status->value,
                'status_label' => $invoice->status->label(),
                'issue_date' => $invoice->issue_date?->format('d/m/Y'),
                'due_date' => $invoice->due_date?->format('d/m/Y'),
            ]);

        return Inertia::render('finance/invoices/Index', [
            'invoices' => $invoices,
            'filters' => $request->only(['status']),
            'statuses' => collect(InvoiceStatus::cases())
                ->map(fn (InvoiceStatus $s) => ['value' => $s->value, 'label' => $s->label()]),
        ]);
    }

    public function show(Request $request, Invoice $invoice): Response
    {
        $this->authorize('view', $invoice);

        $invoice->load(['items', 'client:id,name', 'event:id,title,reference', 'quote:id,reference', 'payments']);

        return Inertia::render('finance/invoices/Show', [
            'invoice' => [
                ...$invoice->toArray(),
                'status' => $invoice->status->value,
                'status_label' => $invoice->status->label(),
                'balance' => $invoice->balance(),
                'issue_date' => $invoice->issue_date?->format('d/m/Y'),
                'due_date' => $invoice->due_date?->format('Y-m-d'),
                'payments' => $invoice->payments->map(fn ($p) => [
                    'id' => $p->id,
                    'amount' => $p->amount,
                    'method' => $p->method,
                    'reference' => $p->reference,
                    'paid_at' => $p->paid_at->format('d/m/Y'),
                ]),
            ],
            'can' => [
                'issue' => $request->user()->can('update', $invoice) && $invoice->status === InvoiceStatus::Draft,
                'pay' => $request->user()->can('payments.record') && $invoice->status->acceptsPayments(),
                'creditNote' => $request->user()->can('invoices.create')
                    && $invoice->type === Invoice::TYPE_INVOICE
                    && $invoice->status !== InvoiceStatus::Draft,
            ],
        ]);
    }

    public function issue(Request $request, Invoice $invoice): RedirectResponse
    {
        $this->authorize('update', $invoice);

        if ($invoice->status !== InvoiceStatus::Draft) {
            throw ValidationException::withMessages(['status' => 'Cette facture est déjà émise.']);
        }

        $validated = $request->validate(['due_date' => ['nullable', 'date']]);

        $invoice->forceFill([
            'status' => InvoiceStatus::Issued,
            'issue_date' => $invoice->issue_date ?? now()->toDateString(),
            'due_date' => $validated['due_date'] ?? $invoice->due_date,
        ])->save();

        return back()->with('success', 'Facture émise.');
    }

    public function recordPayment(Request $request, Invoice $invoice, RecordPaymentAction $action): RedirectResponse
    {
        $this->authorize('recordPayment', $invoice);

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0'],
            'method' => ['nullable', 'string', 'max:50'],
            'reference' => ['nullable', 'string', 'max:100'],
            'paid_at' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $action->execute($invoice, [
            ...$validated,
            'amount' => (string) $validated['amount'],
        ], $request->user());

        return back()->with('success', 'Paiement enregistré.');
    }

    public function creditNote(Request $request, Invoice $invoice, CreateCreditNoteAction $action): RedirectResponse
    {
        abort_unless($request->user()->can('invoices.create'), 403);

        $credit = $action->execute($invoice, $request->user());

        return redirect()->route('finance.invoices.show', $credit)
            ->with('success', "Avoir {$credit->reference} créé.");
    }

    public function pdf(Request $request, Invoice $invoice): HttpResponse
    {
        $this->authorize('view', $invoice);

        $invoice->load(['items', 'client', 'event']);

        return Pdf::loadView('pdf.invoice', [
            'invoice' => $invoice,
            'tenant' => app(TenantContext::class)->tenant(),
        ])->download("{$invoice->reference}.pdf");
    }
}
