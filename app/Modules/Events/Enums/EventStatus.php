<?php

declare(strict_types=1);

namespace App\Modules\Events\Enums;

/**
 * Workflow événementiel du CDC §8.2. Transitions strictement contrôlées :
 * avancée séquentielle + annulation possible tant que l'événement n'est
 * pas réalisé.
 */
enum EventStatus: string
{
    case Demande = 'demande';
    case Qualification = 'qualification';
    case Proposition = 'proposition';
    case Devis = 'devis';
    case ValidationClient = 'validation_client';
    case Confirme = 'confirme';
    case Preparation = 'preparation';
    case Realisation = 'realisation';
    case Cloture = 'cloture';
    case Facturation = 'facturation';
    case Annule = 'annule';

    /**
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Demande => [self::Qualification, self::Annule],
            self::Qualification => [self::Proposition, self::Annule],
            self::Proposition => [self::Devis, self::Annule],
            self::Devis => [self::ValidationClient, self::Annule],
            self::ValidationClient => [self::Confirme, self::Annule],
            self::Confirme => [self::Preparation, self::Annule],
            self::Preparation => [self::Realisation, self::Annule],
            self::Realisation => [self::Cloture],
            self::Cloture => [self::Facturation],
            self::Facturation, self::Annule => [],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedTransitions(), true);
    }

    public function label(): string
    {
        return match ($this) {
            self::Demande => 'Demande',
            self::Qualification => 'Qualification',
            self::Proposition => 'Proposition',
            self::Devis => 'Devis',
            self::ValidationClient => 'Validation client',
            self::Confirme => 'Confirmé',
            self::Preparation => 'Préparation',
            self::Realisation => 'Réalisation',
            self::Cloture => 'Clôture',
            self::Facturation => 'Facturation / Bilan',
            self::Annule => 'Annulé',
        };
    }
}
