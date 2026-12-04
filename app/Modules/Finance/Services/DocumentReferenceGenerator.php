<?php

declare(strict_types=1);

namespace App\Modules\Finance\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Database\UniqueConstraintViolationException;

/**
 * Numérotation des documents financiers : {PREFIX}-{AAAA}-{NNNN}, séquence
 * par tenant et par année. Le préfixe des factures est configurable par
 * tenant (CDC §9.2) via tenants.settings.
 */
class DocumentReferenceGenerator
{
    /**
     * @param  class-string<Model>  $modelClass
     */
    public function next(string $modelClass, string $prefix): string
    {
        $year = now()->year;
        $full = "{$prefix}-{$year}-";

        // Inclut les documents archivés (soft delete) dans la séquence.
        $last = $modelClass::query()
            ->withoutGlobalScope(SoftDeletingScope::class)
            ->where('reference', 'like', $full.'%')
            ->orderByDesc('reference')
            ->value('reference');

        $sequence = $last !== null
            ? (int) substr((string) $last, strlen($full)) + 1
            : 1;

        return $full.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Sauvegarde le modèle avec une référence unique (retry anti-collision).
     */
    public function saveWithReference(Model $model, string $prefix): void
    {
        $attempts = 0;

        do {
            try {
                $model->forceFill(['reference' => $this->next($model::class, $prefix)]);
                $model->save();

                return;
            } catch (UniqueConstraintViolationException $e) {
                $attempts++;

                if ($attempts >= 3) {
                    throw $e;
                }
            }
        } while (true);
    }
}
