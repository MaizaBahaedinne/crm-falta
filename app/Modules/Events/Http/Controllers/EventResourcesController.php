<?php

declare(strict_types=1);

namespace App\Modules\Events\Http\Controllers;

use App\Core\Tenancy\Rules\SameTenant;
use App\Modules\Events\Actions\ReserveResourceAction;
use App\Modules\Events\Models\Event;
use App\Modules\Events\Models\EventResource;
use App\Modules\Events\Models\Resource;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EventResourcesController
{
    use AuthorizesRequests;

    public function store(Request $request, Event $event, ReserveResourceAction $action): RedirectResponse
    {
        $this->authorize('update', $event);

        $validated = $request->validate([
            'resource_id' => ['required', 'integer', new SameTenant(Resource::class)],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $resource = Resource::query()->findOrFail((int) $validated['resource_id']);

        $action->execute(
            $event,
            $resource,
            (int) ($validated['quantity'] ?? 1),
            $validated['notes'] ?? null,
        );

        return back()->with('success', 'Ressource réservée.');
    }

    public function destroy(Request $request, Event $event, EventResource $reservation): RedirectResponse
    {
        $this->authorize('update', $event);
        abort_unless($reservation->event_id === $event->id, 404);

        $reservation->delete();

        return back();
    }
}
