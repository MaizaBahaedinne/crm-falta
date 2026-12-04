<?php

declare(strict_types=1);

namespace App\Modules\Pwa\Http\Controllers;

use App\Core\Tenancy\TenantContext;
use App\Modules\Events\Enums\EventStatus;
use App\Modules\Events\Models\Event;
use App\Modules\Events\Models\EventChecklist;
use App\Modules\Events\Models\EventChecklistItem;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Instantané des données consultables hors ligne (CDC §15).
 *
 * Périmètre volontairement restreint aux données opérationnelles terrain :
 * événements confirmés / en préparation / en cours et leurs checklists.
 * Aucune donnée financière (budgets, devis, factures) ni personnelle
 * (coordonnées client) n'est exposée. La réponse est marquée no-store :
 * elle n'est stockée que côté navigateur de l'utilisateur connecté et
 * effacée à la déconnexion.
 */
class OfflineDataController
{
    use AuthorizesRequests;

    public const MAX_EVENTS = 50;

    public function __invoke(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Event::class);

        $events = Event::query()
            ->whereIn('status', [EventStatus::Confirme, EventStatus::Preparation, EventStatus::Realisation])
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', now()->subDay()))
            ->with(['checklists.items' => fn ($q) => $q->orderBy('position')])
            ->orderByRaw('starts_at IS NULL, starts_at')
            ->limit(self::MAX_EVENTS)
            ->get();

        return response()->json([
            'generated_at' => now()->toIso8601String(),
            'user_id' => $request->user()?->id,
            'tenant_id' => app(TenantContext::class)->id(),
            'events' => $events->map(fn (Event $event): array => [
                'id' => $event->id,
                'reference' => $event->reference,
                'title' => $event->title,
                'status' => $event->status->value,
                'status_label' => $event->status->label(),
                'starts_at' => $event->starts_at?->toIso8601String(),
                'ends_at' => $event->ends_at?->toIso8601String(),
                'venue' => $event->venue,
                'address' => $event->address,
                'city' => $event->city,
                'can_update' => $request->user()?->can('update', $event) ?? false,
                'checklists' => $event->checklists->map(fn (EventChecklist $checklist): array => [
                    'id' => $checklist->id,
                    'name' => $checklist->name,
                    'items' => $checklist->items->map(fn (EventChecklistItem $item): array => [
                        'id' => $item->id,
                        'label' => $item->label,
                        'is_done' => $item->is_done,
                        'version' => $item->updated_at?->toIso8601String(),
                    ])->values(),
                ])->values(),
            ])->values(),
        ])->header('Cache-Control', 'no-store, private');
    }
}
