<?php

declare(strict_types=1);

namespace App\Core\Shared\Contracts;

use Illuminate\Database\Eloquent\Model;

/**
 * Contrat de rentabilité d'un événement : défini dans le Core pour que
 * le module Events puisse l'afficher sans dépendre du module Finance
 * (qui fournit l'implémentation et la binde dans son provider).
 */
interface EventProfitabilityProvider
{
    /**
     * @return array<string, string|null>
     */
    public function forEvent(Model $event): array;
}
