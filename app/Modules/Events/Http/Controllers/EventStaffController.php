<?php

declare(strict_types=1);

namespace App\Modules\Events\Http\Controllers;

use App\Core\Tenancy\Rules\TenantMember;
use App\Modules\Events\Models\Event;
use App\Modules\Events\Models\EventStaff;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EventStaffController
{
    use AuthorizesRequests;

    public function store(Request $request, Event $event): RedirectResponse
    {
        $this->authorize('update', $event);

        $validated = $request->validate([
            'user_id' => ['required', 'integer', new TenantMember],
            'role' => ['nullable', 'string', 'max:100'],
        ]);

        EventStaff::query()->firstOrCreate(
            ['event_id' => $event->id, 'user_id' => (int) $validated['user_id']],
            ['role' => $validated['role'] ?? null],
        );

        return back()->with('success', 'Collaborateur affecté.');
    }

    public function destroy(Request $request, Event $event, EventStaff $staff): RedirectResponse
    {
        $this->authorize('update', $event);
        abort_unless($staff->event_id === $event->id, 404);

        $staff->delete();

        return back()->with('success', 'Affectation retirée.');
    }
}
