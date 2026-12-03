<?php

declare(strict_types=1);

namespace App\Modules\CRM\Http\Controllers;

use App\Modules\CRM\Actions\ConvertLeadAction;
use App\Modules\CRM\Http\Requests\StoreLeadRequest;
use App\Modules\CRM\Models\Lead;
use App\Modules\CRM\Models\LeadSource;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LeadsController
{
    use AuthorizesRequests;

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Lead::class);

        $leads = Lead::query()
            ->with(['owner:id,name', 'leadSource:id,name'])
            ->when($request->string('q')->isNotEmpty(), function ($query) use ($request): void {
                $q = $request->string('q')->toString();
                $query->where(fn ($sub) => $sub
                    ->where('name', 'like', "%{$q}%")
                    ->orWhere('company', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%"));
            })
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->latest()
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Lead $lead) => [
                'id' => $lead->id,
                'name' => $lead->name,
                'company' => $lead->company,
                'email' => $lead->email,
                'phone' => $lead->phone,
                'event_type' => $lead->event_type,
                'desired_date' => $lead->desired_date?->format('d/m/Y'),
                'city' => $lead->city,
                'participants' => $lead->participants,
                'budget_estimate' => $lead->budget_estimate,
                'status' => $lead->status,
                'client_id' => $lead->client_id,
                'owner' => $lead->owner?->name,
                'source' => $lead->leadSource?->name,
            ]);

        return Inertia::render('crm/leads/Index', [
            'leads' => $leads,
            'filters' => $request->only(['q', 'status']),
            'leadSources' => LeadSource::query()->orderBy('name')->get(['id', 'name']),
            'can' => [
                'create' => $request->user()->can('create', Lead::class),
                'convert' => $request->user()->can('leads.convert'),
                'delete' => $request->user()->can('leads.delete'),
            ],
        ]);
    }

    public function store(StoreLeadRequest $request): RedirectResponse
    {
        Lead::query()->create($request->validated());

        return back()->with('success', 'Prospect créé.');
    }

    public function update(StoreLeadRequest $request, Lead $lead): RedirectResponse
    {
        $lead->update($request->validated());

        return back()->with('success', 'Prospect mis à jour.');
    }

    public function destroy(Request $request, Lead $lead): RedirectResponse
    {
        $this->authorize('delete', $lead);

        $lead->delete();

        return back()->with('success', 'Prospect supprimé.');
    }

    public function convert(Request $request, Lead $lead, ConvertLeadAction $action): RedirectResponse
    {
        $this->authorize('convert', $lead);

        $client = $action->execute($lead);

        return redirect()
            ->route('crm.clients.show', $client)
            ->with('success', 'Prospect converti en client et opportunité.');
    }
}
