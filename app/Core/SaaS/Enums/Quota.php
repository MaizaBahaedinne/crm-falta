<?php

declare(strict_types=1);

namespace App\Core\SaaS\Enums;

/**
 * Quotas commerciaux d'un plan (clé = entrée de plans.limits ;
 * null ou absent = illimité).
 */
enum Quota: string
{
    case Users = 'users';
    case EventsPerMonth = 'events_per_month';
    case AiRequestsPerDay = 'ai_requests_per_day';
    case EmailsPerMonth = 'emails_per_month';

    public function label(): string
    {
        return match ($this) {
            self::Users => 'Utilisateurs',
            self::EventsPerMonth => 'Événements créés par mois',
            self::AiRequestsPerDay => 'Requêtes IA par jour',
            self::EmailsPerMonth => 'Emails marketing par mois',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(fn (self $q): string => $q->value, self::cases());
    }
}
