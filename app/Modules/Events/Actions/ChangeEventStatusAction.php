<?php

declare(strict_types=1);

namespace App\Modules\Events\Actions;

use App\Models\User;
use App\Modules\Events\Enums\EventStatus;
use App\Modules\Events\Models\Event;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Transitions de statut contrôlées (CDC §8.2) :
 * - transition autorisée par le workflow uniquement ;
 * - confirmation : client + responsable + dates valides obligatoires ;
 * - confirmation/annulation : permissions dédiées events.confirm / events.cancel ;
 * - chaque changement est historisé.
 */
class ChangeEventStatusAction
{
    public function execute(Event $event, EventStatus $target, User $actor): void
    {
        if (! $event->status->canTransitionTo($target)) {
            throw ValidationException::withMessages([
                'status' => "Transition impossible : {$event->status->label()} → {$target->label()}.",
            ]);
        }

        if ($target === EventStatus::Confirme) {
            if (! $actor->can('events.confirm')) {
                throw new AuthorizationException('Permission events.confirm requise.');
            }

            $this->assertConfirmable($event);
        }

        if ($target === EventStatus::Annule && ! $actor->can('events.cancel')) {
            throw new AuthorizationException('Permission events.cancel requise.');
        }

        $from = $event->status;

        DB::transaction(function () use ($event, $target, $from, $actor): void {
            $event->forceFill(['status' => $target])->save();

            activity()
                ->performedOn($event)
                ->causedBy($actor)
                ->withProperties(['from' => $from->value, 'to' => $target->value])
                ->event('status_changed')
                ->log("Statut : {$from->label()} → {$target->label()}");
        });
    }

    /**
     * CDC §8.2 : un événement confirmé doit disposer au minimum d'un
     * client, d'un responsable et de dates valides.
     */
    private function assertConfirmable(Event $event): void
    {
        $errors = [];

        if ($event->client_id === null) {
            $errors['client_id'] = 'Un client est requis pour confirmer l\'événement.';
        }

        if ($event->manager_id === null) {
            $errors['manager_id'] = 'Un chef de projet est requis pour confirmer l\'événement.';
        }

        if ($event->starts_at === null) {
            $errors['starts_at'] = 'Une date de début est requise pour confirmer l\'événement.';
        } elseif ($event->ends_at !== null && $event->ends_at->lessThan($event->starts_at)) {
            $errors['ends_at'] = 'La date de fin doit être postérieure à la date de début.';
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }
}
