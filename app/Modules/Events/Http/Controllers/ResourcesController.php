<?php

declare(strict_types=1);

namespace App\Modules\Events\Http\Controllers;

use App\Modules\Events\Models\Resource;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ResourcesController
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('events.view'), 403);

        return Inertia::render('events/resources/Index', [
            'resources' => Resource::query()
                ->withCount('reservations')
                ->orderBy('name')
                ->get()
                ->map(fn (Resource $resource) => [
                    'id' => $resource->id,
                    'name' => $resource->name,
                    'category' => $resource->category,
                    'description' => $resource->description,
                    'is_active' => $resource->is_active,
                    'reservations_count' => $resource->reservations_count,
                ]),
            'can' => ['manage' => $request->user()->can('team.manage')],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('team.manage'), 403);

        Resource::query()->create($this->validated($request));

        return back()->with('success', 'Ressource ajoutée.');
    }

    public function update(Request $request, Resource $resource): RedirectResponse
    {
        abort_unless($request->user()->can('team.manage'), 403);

        $resource->update($this->validated($request));

        return back()->with('success', 'Ressource mise à jour.');
    }

    public function destroy(Request $request, Resource $resource): RedirectResponse
    {
        abort_unless($request->user()->can('team.manage'), 403);

        $resource->delete();

        return back()->with('success', 'Ressource archivée.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
    }
}
