<?php

declare(strict_types=1);

namespace App\Modules\Events\Services;

use App\Core\Tenancy\TenantContext;
use App\Modules\Events\Models\Event;
use Illuminate\Database\UniqueConstraintViolationException;

/**
 * Référence unique par tenant : EV-AAAA-NNNN. L'unicité est garantie par
 * la contrainte unique (tenant_id, reference) ; en cas de collision
 * concurrente, on retente.
 */
class EventReferenceGenerator
{
    public function next(): string
    {
        $year = now()->year;
        $prefix = "EV-{$year}-";

        $last = Event::query()
            ->withTrashed()
            ->where('reference', 'like', $prefix.'%')
            ->orderByDesc('reference')
            ->value('reference');

        $sequence = $last !== null
            ? (int) substr($last, strlen($prefix)) + 1
            : 1;

        return $prefix.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Crée l'événement avec une référence unique (3 tentatives en cas de
     * collision concurrente sur la contrainte unique).
     *
     * @param  array<string, mixed>  $attributes
     */
    public function createWithReference(array $attributes): Event
    {
        // Garantit un contexte tenant (lève une exception sinon).
        app(TenantContext::class)->id();

        $attempts = 0;

        do {
            try {
                $event = new Event($attributes);
                // "reference" n'est pas fillable : attribuée uniquement ici.
                $event->forceFill(['reference' => $this->next()]);
                $event->save();

                return $event;
            } catch (UniqueConstraintViolationException $e) {
                $attempts++;

                if ($attempts >= 3) {
                    throw $e;
                }
            }
        } while (true);
    }
}
