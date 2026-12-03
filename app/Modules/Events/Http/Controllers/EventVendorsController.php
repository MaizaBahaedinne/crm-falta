<?php

declare(strict_types=1);

namespace App\Modules\Events\Http\Controllers;

use App\Core\Tenancy\Rules\SameTenant;
use App\Modules\Events\Models\Event;
use App\Modules\Events\Models\EventVendor;
use App\Modules\Vendors\Models\Vendor;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EventVendorsController
{
    use AuthorizesRequests;

    public function store(Request $request, Event $event): RedirectResponse
    {
        $this->authorize('update', $event);

        $validated = $request->validate([
            'vendor_id' => ['required', 'integer', new SameTenant(Vendor::class)],
            'service' => ['nullable', 'string', 'max:255'],
            'cost' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
        ]);

        $event->vendors()->create($validated);

        return back()->with('success', 'Prestataire affecté.');
    }

    /**
     * Notation interne de la prestation (CDC §10).
     */
    public function update(Request $request, Event $event, EventVendor $prestation): RedirectResponse
    {
        $this->authorize('update', $event);
        abort_unless($prestation->event_id === $event->id, 404);

        $validated = $request->validate([
            'rating' => ['nullable', 'integer', 'min:1', 'max:5'],
            'cost' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'service' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $prestation->update($validated);

        return back()->with('success', 'Prestation mise à jour.');
    }

    public function destroy(Request $request, Event $event, EventVendor $prestation): RedirectResponse
    {
        $this->authorize('update', $event);
        abort_unless($prestation->event_id === $event->id, 404);

        $prestation->delete();

        return back();
    }
}
