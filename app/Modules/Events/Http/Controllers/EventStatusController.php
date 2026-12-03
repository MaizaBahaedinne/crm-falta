<?php

declare(strict_types=1);

namespace App\Modules\Events\Http\Controllers;

use App\Modules\Events\Actions\ChangeEventStatusAction;
use App\Modules\Events\Enums\EventStatus;
use App\Modules\Events\Models\Event;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EventStatusController
{
    use AuthorizesRequests;

    public function __invoke(Request $request, Event $event, ChangeEventStatusAction $action): RedirectResponse
    {
        $this->authorize('update', $event);

        $validated = $request->validate([
            'status' => ['required', Rule::enum(EventStatus::class)],
        ]);

        $action->execute($event, EventStatus::from($validated['status']), $request->user());

        return back()->with('success', 'Statut mis à jour.');
    }
}
