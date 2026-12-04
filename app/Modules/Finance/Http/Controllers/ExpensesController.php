<?php

declare(strict_types=1);

namespace App\Modules\Finance\Http\Controllers;

use App\Modules\Events\Models\Event;
use App\Modules\Finance\Http\Requests\StoreExpenseRequest;
use App\Modules\Finance\Models\Expense;
use App\Modules\Vendors\Models\Vendor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ExpensesController
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('finance.view'), 403);

        $expenses = Expense::query()
            ->with(['event:id,title,reference', 'vendor:id,name'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('event_id'), fn ($q) => $q->where('event_id', (int) $request->input('event_id')))
            ->latest()
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Expense $expense) => [
                'id' => $expense->id,
                'label' => $expense->label,
                'category' => $expense->category,
                'amount' => $expense->amount,
                'currency' => $expense->currency,
                'status' => $expense->status,
                'spent_at' => $expense->spent_at?->format('d/m/Y'),
                'event' => $expense->event ? "{$expense->event->reference} — {$expense->event->title}" : null,
                'vendor' => $expense->vendor?->name,
            ]);

        return Inertia::render('finance/expenses/Index', [
            'expenses' => $expenses,
            'filters' => $request->only(['status', 'event_id']),
            'events' => Event::query()->orderByDesc('starts_at')->limit(100)->get(['id', 'title', 'reference']),
            'vendors' => Vendor::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'can' => ['manage' => $request->user()->can('invoices.create')],
        ]);
    }

    public function store(StoreExpenseRequest $request): RedirectResponse
    {
        Expense::query()->create($request->payload());

        return back()->with('success', 'Dépense enregistrée.');
    }

    public function update(StoreExpenseRequest $request, Expense $expense): RedirectResponse
    {
        $expense->update($request->payload());

        return back()->with('success', 'Dépense mise à jour.');
    }

    public function destroy(Request $request, Expense $expense): RedirectResponse
    {
        abort_unless($request->user()->can('invoices.create'), 403);

        // Les dépenses payées ne se suppriment pas (CDC §17).
        abort_if($expense->status === Expense::STATUS_PAID, 422, 'Une dépense payée ne peut pas être supprimée.');

        $expense->delete();

        return back()->with('success', 'Dépense supprimée.');
    }
}
