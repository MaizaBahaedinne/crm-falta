<?php

declare(strict_types=1);

namespace App\Core\Notifications;

/** Catégories du centre de notifications (préférences par catégorie). */
enum NotificationCategory: string
{
    case Assignments = 'assignments';
    case Events = 'events';
    case Finance = 'finance';
    case Marketing = 'marketing';
    case Automation = 'automation';
    case Team = 'team';
    case Billing = 'billing';
    case Imports = 'imports';

    public function label(): string
    {
        return match ($this) {
            self::Assignments => 'Attributions (prospects, clients, tâches)',
            self::Events => 'Événements (affectations, changements de statut)',
            self::Finance => 'Finance (paiements, devis acceptés, retards)',
            self::Marketing => 'Marketing (campagnes envoyées)',
            self::Automation => 'Automatisations',
            self::Team => 'Équipe et accès',
            self::Billing => 'Abonnement et facturation',
            self::Imports => 'Imports de données (fin de traitement)',
        };
    }

    /** @return list<array{value: string, label: string}> */
    public static function options(): array
    {
        return array_map(fn (self $c) => ['value' => $c->value, 'label' => $c->label()], self::cases());
    }
}
