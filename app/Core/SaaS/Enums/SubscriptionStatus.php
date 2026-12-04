<?php

declare(strict_types=1);

namespace App\Core\SaaS\Enums;

/**
 * Cycle de vie d'un abonnement :
 * trialing → active ⇄ past_due → (cancelled →) expired.
 */
enum SubscriptionStatus: string
{
    case Trialing = 'trialing';
    case Active = 'active';
    case PastDue = 'past_due';
    case Cancelled = 'cancelled';
    case Expired = 'expired';

    /** Statuts donnant accès aux droits du plan. */
    public function isCurrent(): bool
    {
        return in_array($this, [self::Trialing, self::Active, self::PastDue, self::Cancelled], true);
    }

    /**
     * @return list<string>
     */
    public static function currentValues(): array
    {
        return array_values(array_map(
            fn (self $s): string => $s->value,
            array_filter(self::cases(), fn (self $s): bool => $s->isCurrent()),
        ));
    }

    public function label(): string
    {
        return match ($this) {
            self::Trialing => 'Essai',
            self::Active => 'Actif',
            self::PastDue => 'Paiement en retard',
            self::Cancelled => 'Résilié (fin de période)',
            self::Expired => 'Terminé',
        };
    }
}
