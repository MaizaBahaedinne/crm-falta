<?php

declare(strict_types=1);

namespace App\Modules\Pwa\Http\Controllers;

use App\Models\User;
use App\Modules\Pwa\Services\OfflineSyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Synchronisation différée : reçoit la file d'opérations hors ligne.
 */
class SyncController
{
    public const MAX_OPERATIONS = 100;

    public function __invoke(Request $request, OfflineSyncService $sync): JsonResponse
    {
        /** @var array{operations: list<array{id: string, type: string, item_id: int, is_done: bool, base_version?: string|null}>} $validated */
        $validated = $request->validate([
            'operations' => ['required', 'array', 'max:'.self::MAX_OPERATIONS],
            'operations.*.id' => ['required', 'string', 'max:64'],
            'operations.*.type' => ['required', 'string', 'in:checklist_item.set'],
            'operations.*.item_id' => ['required', 'integer'],
            'operations.*.is_done' => ['required', 'boolean'],
            'operations.*.base_version' => ['nullable', 'date'],
        ]);

        /** @var User $user */
        $user = $request->user();

        $results = array_map(
            fn (array $operation): array => $sync->apply($user, [
                ...$operation,
                'item_id' => (int) $operation['item_id'],
                'is_done' => filter_var($operation['is_done'], FILTER_VALIDATE_BOOLEAN),
            ]),
            $validated['operations'],
        );

        return response()->json(['results' => $results])->header('Cache-Control', 'no-store, private');
    }
}
