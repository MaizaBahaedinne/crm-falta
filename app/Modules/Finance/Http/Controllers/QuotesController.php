<?php

declare(strict_types=1);

namespace App\Modules\Finance\Http\Controllers;

use App\Core\Tenancy\TenantContext;
use App\Modules\CRM\Models\Client;
use App\Modules\Events\Models\Event;
use App\Modules\Finance\Actions\ChangeQuoteStatusAction;
use App\Modules\Finance\Actions\ConvertQuoteToInvoiceAction;
use App\Modules\Finance\Enums\QuoteStatus;
use App\Modules\Finance\Http\Requests\StoreQuoteRequest;
use App\Modules\Finance\Models\Quote;
use App\Modules\Finance\Services\QuoteService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class QuotesController
{
    use AuthorizesRequests;

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Quote::class);

        $quotes = Quote::query()
            ->with('client:id,name')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->latest()
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Quote $quote) => [
                'id' => $quote->id,
                'reference' => $quote->reference,
                'version' => $quote->version,
                'client' => $quote->client?->name,
                'total' => $quote->total,
                'currency' => $quote->currency,
                'status' => $quote->status->value,
                'status_label' => $quote->status->label(),
                'valid_until' => $quote->valid_until?->format('d/m/Y'),
            ]);

        return Inertia::render('finance/quotes/Index', [
            'quotes' => $quotes,
            'filters' => $request->only(['status']),
            'statuses' => collect(QuoteStatus::cases())
                ->map(fn (QuoteStatus $s) => ['value' => $s->value, 'label' => $s->label()]),
            'clients' => Client::query()->orderBy('name')->get(['id', 'name']),
            'events' => Event::query()->orderByDesc('starts_at')->limit(100)->get(['id', 'title', 'reference']),
            'can' => ['create' => $request->user()->can('quotes.create')],
        ]);
    }

    public function show(Request $request, Quote $quote): Response
    {
        $this->authorize('view', $quote);

        $quote->load(['items', 'client:id,name', 'event:id,title,reference']);

        return Inertia::render('finance/quotes/Show', [
            'quote' => [
                ...$quote->toArray(),
                'status' => $quote->status->value,
                'status_label' => $quote->status->label(),
                'valid_until' => $quote->valid_until?->format('Y-m-d'),
            ],
            'allowedTransitions' => collect($quote->status->allowedTransitions())
                ->map(fn (QuoteStatus $s) => ['value' => $s->value, 'label' => $s->label()])
                ->values(),
            'clients' => Client::query()->orderBy('name')->get(['id', 'name']),
            'events' => Event::query()->orderByDesc('starts_at')->limit(100)->get(['id', 'title', 'reference']),
            'can' => [
                'update' => $request->user()->can('update', $quote) && $quote->status->isEditable(),
                'approve' => $request->user()->can('quotes.approve'),
                'invoice' => $request->user()->can('invoices.create') && $quote->status === QuoteStatus::Accepted,
            ],
        ]);
    }

    public function store(StoreQuoteRequest $request, QuoteService $service): RedirectResponse
    {
        $quote = $service->create($request->documentAttributes(), $request->itemsPayload());

        return redirect()->route('finance.quotes.show', $quote)->with('success', "Devis {$quote->reference} créé.");
    }

    public function update(StoreQuoteRequest $request, Quote $quote, QuoteService $service): RedirectResponse
    {
        $this->authorize('update', $quote);

        $service->update($quote, $request->documentAttributes(), $request->itemsPayload());

        return back()->with('success', 'Devis mis à jour.');
    }

    public function changeStatus(Request $request, Quote $quote, ChangeQuoteStatusAction $action): RedirectResponse
    {
        $this->authorize('update', $quote);

        $validated = $request->validate(['status' => ['required', Rule::enum(QuoteStatus::class)]]);

        $action->execute($quote, QuoteStatus::from($validated['status']), $request->user());

        return back()->with('success', 'Statut du devis mis à jour.');
    }

    public function newVersion(Request $request, Quote $quote, QuoteService $service): RedirectResponse
    {
        $this->authorize('update', $quote);

        $copy = $service->newVersion($quote);

        return redirect()->route('finance.quotes.show', $copy)
            ->with('success', "Version {$copy->version} créée ({$copy->reference}).");
    }

    public function toInvoice(Request $request, Quote $quote, ConvertQuoteToInvoiceAction $action): RedirectResponse
    {
        abort_unless($request->user()->can('invoices.create'), 403);

        $invoice = $action->execute($quote);

        return redirect()->route('finance.invoices.show', $invoice)
            ->with('success', "Facture {$invoice->reference} créée depuis le devis.");
    }

    public function pdf(Request $request, Quote $quote): HttpResponse
    {
        $this->authorize('view', $quote);

        $quote->load(['items', 'client', 'event']);

        return Pdf::loadView('pdf.quote', [
            'quote' => $quote,
            'tenant' => app(TenantContext::class)->tenant(),
        ])->download("{$quote->reference}.pdf");
    }
}
