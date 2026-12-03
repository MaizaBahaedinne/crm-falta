<?php

declare(strict_types=1);

namespace App\Modules\Events\Http\Controllers;

use App\Modules\Events\Models\Event;
use App\Modules\Events\Models\EventChecklist;
use App\Modules\Events\Models\EventChecklistItem;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EventChecklistsController
{
    use AuthorizesRequests;

    public function store(Request $request, Event $event): RedirectResponse
    {
        $this->authorize('update', $event);

        $validated = $request->validate(['name' => ['required', 'string', 'max:255']]);

        $event->checklists()->create($validated);

        return back()->with('success', 'Checklist créée.');
    }

    public function destroy(Request $request, Event $event, EventChecklist $checklist): RedirectResponse
    {
        $this->authorize('update', $event);
        abort_unless($checklist->event_id === $event->id, 404);

        $checklist->delete();

        return back();
    }

    public function storeItem(Request $request, Event $event, EventChecklist $checklist): RedirectResponse
    {
        $this->authorize('update', $event);
        abort_unless($checklist->event_id === $event->id, 404);

        $validated = $request->validate(['label' => ['required', 'string', 'max:255']]);

        $checklist->items()->create([
            'label' => $validated['label'],
            'position' => (int) $checklist->items()->max('position') + 1,
        ]);

        return back();
    }

    public function toggleItem(Request $request, Event $event, EventChecklist $checklist, EventChecklistItem $item): RedirectResponse
    {
        $this->authorize('update', $event);
        abort_unless($checklist->event_id === $event->id && $item->checklist_id === $checklist->id, 404);

        $item->update(['is_done' => ! $item->is_done]);

        return back();
    }

    public function destroyItem(Request $request, Event $event, EventChecklist $checklist, EventChecklistItem $item): RedirectResponse
    {
        $this->authorize('update', $event);
        abort_unless($checklist->event_id === $event->id && $item->checklist_id === $checklist->id, 404);

        $item->delete();

        return back();
    }
}
