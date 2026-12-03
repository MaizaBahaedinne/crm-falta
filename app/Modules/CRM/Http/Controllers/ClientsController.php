<?php

declare(strict_types=1);

namespace App\Modules\CRM\Http\Controllers;

use App\Modules\CRM\Http\Requests\StoreClientRequest;
use App\Modules\CRM\Models\Client;
use App\Modules\CRM\Models\LeadSource;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Activitylog\Models\Activity;

class ClientsController
{
    use AuthorizesRequests;

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Client::class);

        $clients = Client::query()
            ->with('owner:id,name')
            ->when($request->string('q')->isNotEmpty(), function ($query) use ($request): void {
                $q = $request->string('q')->toString();
                $query->where(function ($sub) use ($q): void {
                    $sub->where('name', 'like', "%{$q}%")
                        ->orWhere('trade_name', 'like', "%{$q}%")
                        ->orWhere('email', 'like', "%{$q}%")
                        ->orWhere('phone', 'like', "%{$q}%")
                        ->orWhere('tax_id', 'like', "%{$q}%");
                });
            })
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->string('type')))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Client $client) => [
                'id' => $client->id,
                'type' => $client->type,
                'name' => $client->name,
                'email' => $client->email,
                'phone' => $client->phone,
                'city' => $client->city,
                'status' => $client->status,
                'owner' => $client->owner?->name,
            ]);

        return Inertia::render('crm/clients/Index', [
            'clients' => $clients,
            'filters' => $request->only(['q', 'status', 'type']),
            'leadSources' => LeadSource::query()->orderBy('name')->get(['id', 'name']),
            'can' => [
                'create' => $request->user()->can('create', Client::class),
                'delete' => $request->user()->can('clients.delete'),
            ],
        ]);
    }

    public function show(Request $request, Client $client): Response
    {
        $this->authorize('view', $client);

        $client->load(['contacts', 'owner:id,name', 'leadSource:id,name',
            'opportunities' => fn ($q) => $q->with('stage:id,name')->latest(),
        ]);

        $activities = Activity::query()
            ->where('subject_type', Client::class)
            ->where('subject_id', $client->id)
            ->latest()
            ->limit(30)
            ->get()
            ->map(fn (Activity $a): array => [
                'id' => $a->id,
                'description' => $a->description,
                'event' => $a->event,
                'causer' => $a->causer?->getAttribute('name') ?? 'Système',
                'date' => $a->created_at?->format('d/m/Y H:i'),
            ]);

        return Inertia::render('crm/clients/Show', [
            'client' => $client,
            'activities' => $activities,
            'leadSources' => LeadSource::query()->orderBy('name')->get(['id', 'name']),
            'can' => [
                'update' => $request->user()->can('update', $client),
                'delete' => $request->user()->can('delete', $client),
            ],
        ]);
    }

    public function store(StoreClientRequest $request): RedirectResponse
    {
        $client = Client::query()->create($request->safe()->except('force'));

        return redirect()->route('crm.clients.show', $client)->with('success', 'Client créé.');
    }

    public function update(StoreClientRequest $request, Client $client): RedirectResponse
    {
        $client->update($request->safe()->except('force'));

        return back()->with('success', 'Client mis à jour.');
    }

    public function destroy(Request $request, Client $client): RedirectResponse
    {
        $this->authorize('delete', $client);

        $client->delete(); // soft delete (archivage, CDC §17)

        return redirect()->route('crm.clients.index')->with('success', 'Client archivé.');
    }
}
