<?php

declare(strict_types=1);

namespace App\Modules\Events\Actions;

use App\Modules\Events\Enums\EventStatus;
use App\Modules\Events\Models\Event;
use App\Modules\Events\Models\EventResource;
use App\Modules\Events\Models\Resource;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * Réserve une ressource pour un événement avec détection des conflits
 * (CDC §8.4 / test prioritaire §20-7) : une ressource ne peut pas être
 * réservée pour deux événements dont les créneaux se chevauchent.
 */
class ReserveResourceAction
{
    public function execute(Event $event, Resource $resource, int $quantity = 1, ?string $notes = null): EventResource
    {
        if ($event->starts_at === null) {
            throw ValidationException::withMessages([
                'resource_id' => 'Définissez d\'abord les dates de l\'événement avant de réserver une ressource.',
            ]);
        }

        [$start, $end] = $this->interval($event);

        // Candidats : événements non annulés et datés ayant déjà réservé
        // cette ressource (volume faible — vérification fine en PHP).
        $conflict = Event::query()
            ->whereKeyNot($event->id)
            ->where('status', '!=', EventStatus::Annule)
            ->whereNotNull('starts_at')
            ->whereHas('resources', fn ($q) => $q->where('resource_id', $resource->id))
            ->get()
            ->first(function (Event $other) use ($start, $end): bool {
                [$otherStart, $otherEnd] = $this->interval($other);

                return $otherStart->lessThan($end) && $start->lessThan($otherEnd);
            });

        if ($conflict !== null) {
            throw ValidationException::withMessages([
                'resource_id' => "Conflit de réservation : « {$resource->name} » est déjà réservée pour « {$conflict->title} » ({$conflict->reference}) sur ce créneau.",
            ]);
        }

        return EventResource::query()->create([
            'event_id' => $event->id,
            'resource_id' => $resource->id,
            'quantity' => $quantity,
            'notes' => $notes,
        ]);
    }

    /**
     * Créneau effectif d'un événement : sans date de fin explicite, la
     * journée entière est considérée comme occupée.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    private function interval(Event $event): array
    {
        /** @var Carbon $start */
        $start = $event->starts_at;
        $end = $event->ends_at ?? $start->endOfDay();

        return [$start, $end];
    }
}
