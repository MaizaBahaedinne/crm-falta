<?php

declare(strict_types=1);

namespace App\Modules\Events\Http\Controllers;

use App\Modules\Events\Http\Requests\StoreConceptRequest;
use App\Modules\Events\Models\EventCategory;
use App\Modules\Events\Models\EventConcept;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ConceptsController
{
    use AuthorizesRequests;

    public function index(Request $request): Response
    {
        // Lecture : tout utilisateur pouvant voir les événements.
        abort_unless($request->user()->can('events.view'), 403);

        return Inertia::render('events/concepts/Index', [
            'concepts' => EventConcept::query()
                ->with('category:id,name')
                ->orderBy('name')
                ->get()
                ->map(fn (EventConcept $concept) => [
                    'id' => $concept->id,
                    'name' => $concept->name,
                    'category' => $concept->category?->name,
                    'category_id' => $concept->category_id,
                    'description' => $concept->description,
                    'duration_minutes' => $concept->duration_minutes,
                    'capacity_min' => $concept->capacity_min,
                    'capacity_max' => $concept->capacity_max,
                    'base_cost' => $concept->base_cost,
                    'suggested_price' => $concept->suggested_price,
                    'required_staff' => $concept->required_staff,
                    'is_active' => $concept->is_active,
                ]),
            'categories' => EventCategory::query()->orderBy('name')->get(['id', 'name']),
            'can' => [
                'manage' => $request->user()->can('settings.manage'),
            ],
        ]);
    }

    public function store(StoreConceptRequest $request): RedirectResponse
    {
        EventConcept::query()->create($request->validatedWithSlug());

        return back()->with('success', 'Concept ajouté au catalogue.');
    }

    public function update(StoreConceptRequest $request, EventConcept $concept): RedirectResponse
    {
        $concept->update($request->validatedWithSlug());

        return back()->with('success', 'Concept mis à jour.');
    }
}
