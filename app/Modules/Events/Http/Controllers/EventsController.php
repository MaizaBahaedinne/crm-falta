<?php

declare(strict_types=1);

namespace App\Modules\Events\Http\Controllers;

use App\Core\SaaS\Enums\Feature;
use App\Core\SaaS\Enums\Quota;
use App\Core\SaaS\Services\Entitlements;
use App\Core\Shared\Contracts\EventProfitabilityProvider;
use App\Core\Tenancy\TenantContext;
use App\Modules\CRM\Models\Client;
use App\Modules\Events\Enums\EventStatus;
use App\Modules\Events\Http\Requests\StoreEventRequest;
use App\Modules\Events\Models\Event;
use App\Modules\Events\Models\EventConcept;
use App\Modules\Events\Services\EventReferenceGenerator;
use App\Modules\Vendors\Models\Vendor;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Activitylog\Models\Activity;

class EventsController
{
    use AuthorizesRequests;

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Event::class);

        // Mois affiché par le calendrier (format AAAA-MM).
        $month = $request->string('month')->toString();

        if (in_array(preg_match('/^\d{4}-\d{2}$/', $month), [0, false], true)) {
            $month = now()->format('Y-m');
        }

        $monthStart = Carbon::parse($month.'-01')->startOfDay();

        $events = Event::query()
            ->with(['client:id,name', 'manager:id,name', 'concept:id,name'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('city'), fn ($q) => $q->where('city', 'like', '%'.$request->string('city').'%'))
            ->when($request->filled('manager_id'), fn ($q) => $q->where('manager_id', (int) $request->input('manager_id')))
            ->orderByDesc('starts_at')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Event $event) => $this->toRow($event));

        $calendarEvents = Event::query()
            ->with('manager:id,name')
            ->whereNotNull('starts_at')
            ->whereBetween('starts_at', [
                $monthStart,
                $monthStart->endOfMonth()->endOfDay(),
            ])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('city'), fn ($q) => $q->where('city', 'like', '%'.$request->string('city').'%'))
            ->when($request->filled('manager_id'), fn ($q) => $q->where('manager_id', (int) $request->input('manager_id')))
            ->get()
            ->map(fn (Event $event) => [
                'id' => $event->id,
                'title' => $event->title,
                'day' => $event->starts_at?->format('Y-m-d'),
                'status' => $event->status->value,
            ]);

        return Inertia::render('events/Index', [
            'events' => $events,
            'calendarEvents' => $calendarEvents,
            'month' => $month,
            'filters' => $request->only(['status', 'city', 'manager_id', 'view', 'month']),
            'statuses' => $this->statusOptions(),
            'members' => $this->tenantMembers(),
            'clients' => Client::query()->orderBy('name')->get(['id', 'name']),
            'concepts' => EventConcept::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'can' => [
                'create' => $request->user()->can('create', Event::class),
            ],
        ]);
    }

    public function show(Request $request, Event $event): Response
    {
        $this->authorize('view', $event);

        $event->load([
            'client:id,name', 'opportunity:id,title', 'concept:id,name',
            'manager:id,name', 'staff.user:id,name',
            'checklists.items',
            'vendors.vendor:id,name,type',
            'resources.resource:id,name,category',
        ]);

        $activities = Activity::query()
            ->where('subject_type', Event::class)
            ->where('subject_id', $event->id)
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

        return Inertia::render('events/Show', [
            'event' => [
                ...$event->toArray(),
                'status' => $event->status->value,
                'status_label' => $event->status->label(),
                'starts_at' => $event->starts_at?->format('Y-m-d\TH:i'),
                'ends_at' => $event->ends_at?->format('Y-m-d\TH:i'),
            ],
            'allowedTransitions' => collect($event->status->allowedTransitions())
                ->map(fn (EventStatus $s) => ['value' => $s->value, 'label' => $s->label()])
                ->values(),
            'activities' => $activities,
            'members' => $this->tenantMembers(),
            'clients' => Client::query()->orderBy('name')->get(['id', 'name']),
            'concepts' => EventConcept::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'availableVendors' => Vendor::query()
                ->where('is_active', true)->orderBy('name')->get(['id', 'name', 'type']),
            'availableResources' => \App\Modules\Events\Models\Resource::query()
                ->where('is_active', true)->orderBy('name')->get(['id', 'name', 'category']),
            'profitability' => $request->user()->can('finance.view')
                && app(Entitlements::class)->hasFeature(Feature::Finance)
                ? app(EventProfitabilityProvider::class)->forEvent($event)
                : null,
            'can' => [
                'update' => $request->user()->can('update', $event),
                'delete' => $request->user()->can('delete', $event),
                'confirm' => $request->user()->can('events.confirm'),
                'cancel' => $request->user()->can('events.cancel'),
            ],
        ]);
    }

    public function store(StoreEventRequest $request, EventReferenceGenerator $references): RedirectResponse
    {
        app(Entitlements::class)->ensureAvailable(Quota::EventsPerMonth);

        $event = $references->createWithReference($request->validated());

        return redirect()->route('events.show', $event)->with('success', 'Événement créé.');
    }

    public function update(StoreEventRequest $request, Event $event): RedirectResponse
    {
        $event->update($request->validated());

        return back()->with('success', 'Événement mis à jour.');
    }

    public function destroy(Request $request, Event $event): RedirectResponse
    {
        $this->authorize('delete', $event);

        $event->delete();

        return redirect()->route('events.index')->with('success', 'Événement archivé.');
    }

    /**
     * @return array<string, mixed>
     */
    private function toRow(Event $event): array
    {
        return [
            'id' => $event->id,
            'reference' => $event->reference,
            'title' => $event->title,
            'client' => $event->client?->name,
            'manager' => $event->manager?->name,
            'concept' => $event->concept?->name,
            'starts_at' => $event->starts_at?->format('d/m/Y H:i'),
            'city' => $event->city,
            'status' => $event->status->value,
            'status_label' => $event->status->label(),
            'expected_participants' => $event->expected_participants,
        ];
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private function statusOptions(): array
    {
        return array_map(
            fn (EventStatus $s) => ['value' => $s->value, 'label' => $s->label()],
            EventStatus::cases(),
        );
    }

    /**
     * @return Collection<int, array{id: int, name: string}>
     */
    private function tenantMembers(): Collection
    {
        return app(TenantContext::class)->tenant()
            ->users()
            ->orderBy('name')
            ->get(['users.id', 'users.name'])
            ->map(fn ($user) => ['id' => $user->id, 'name' => $user->name]);
    }
}
