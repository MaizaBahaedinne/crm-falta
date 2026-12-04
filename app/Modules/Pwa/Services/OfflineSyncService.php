<?php

declare(strict_types=1);

namespace App\Modules\Pwa\Services;

use App\Models\User;
use App\Modules\Events\Models\EventChecklistItem;
use Illuminate\Support\Carbon;

/**
 * Rejoue les opérations mises en file hors ligne (CDC §15), une par une,
 * avec revalidation complète côté serveur (tenant, permissions, existence).
 *
 * Les opérations portent un état cible (et non une bascule) : rejouer deux
 * fois la même opération est sans effet. Gestion des conflits : si l'élément
 * a été modifié côté serveur après la version vue hors ligne et que l'état
 * diffère, le serveur fait foi et le conflit est renvoyé au client.
 */
class OfflineSyncService
{
    public const STATUS_APPLIED = 'applied';

    public const STATUS_CONFLICT = 'conflict';

    public const STATUS_NOT_FOUND = 'not_found';

    public const STATUS_FORBIDDEN = 'forbidden';

    /**
     * @param  array{id: string, type: string, item_id: int, is_done: bool, base_version?: string|null}  $operation
     * @return array{id: string, status: string, item: array{id: int, is_done: bool, version: string|null}|null}
     */
    public function apply(User $user, array $operation): array
    {
        // Portée tenant assurée par le scope global BelongsToTenant.
        $item = EventChecklistItem::query()->with('checklist.event')->find($operation['item_id']);
        $event = $item?->checklist?->event;

        if ($item === null || $event === null) {
            return $this->result($operation, self::STATUS_NOT_FOUND, null);
        }

        if (! $user->can('update', $event)) {
            return $this->result($operation, self::STATUS_FORBIDDEN, $item);
        }

        if ($item->is_done === $operation['is_done']) {
            return $this->result($operation, self::STATUS_APPLIED, $item);
        }

        $base = isset($operation['base_version']) ? Carbon::parse($operation['base_version']) : null;

        if ($base !== null && $item->updated_at !== null && $item->updated_at->gt($base)) {
            return $this->result($operation, self::STATUS_CONFLICT, $item);
        }

        $item->update(['is_done' => $operation['is_done']]);

        return $this->result($operation, self::STATUS_APPLIED, $item);
    }

    /**
     * @param  array{id: string}  $operation
     * @return array{id: string, status: string, item: array{id: int, is_done: bool, version: string|null}|null}
     */
    private function result(array $operation, string $status, ?EventChecklistItem $item): array
    {
        return [
            'id' => $operation['id'],
            'status' => $status,
            'item' => $item === null ? null : [
                'id' => $item->id,
                'is_done' => $item->is_done,
                'version' => $item->updated_at?->toIso8601String(),
            ],
        ];
    }
}
