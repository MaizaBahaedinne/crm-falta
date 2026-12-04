<?php

declare(strict_types=1);

namespace App\Modules\Finance\Enums;

/**
 * Cycle de vie d'un devis (CDC §9.1). Un devis accepté est figé :
 * toute modification passe par une nouvelle version.
 */
enum QuoteStatus: string
{
    case Draft = 'draft';
    case Sent = 'sent';
    case Accepted = 'accepted';
    case Refused = 'refused';
    case Expired = 'expired';
    case Archived = 'archived';

    /**
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Draft => [self::Sent, self::Archived],
            self::Sent => [self::Accepted, self::Refused, self::Expired, self::Archived],
            self::Refused, self::Expired => [self::Archived],
            self::Accepted, self::Archived => [],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedTransitions(), true);
    }

    public function isEditable(): bool
    {
        return $this === self::Draft;
    }

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Brouillon',
            self::Sent => 'Envoyé',
            self::Accepted => 'Accepté',
            self::Refused => 'Refusé',
            self::Expired => 'Expiré',
            self::Archived => 'Archivé',
        };
    }
}
