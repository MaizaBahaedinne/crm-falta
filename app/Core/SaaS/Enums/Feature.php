<?php

declare(strict_types=1);

namespace App\Core\SaaS\Enums;

/**
 * Modules optionnels activables par plan. CRM, événements, prestataires,
 * ressources et équipe font partie du socle, toujours inclus.
 */
enum Feature: string
{
    case Finance = 'finance';
    case Marketing = 'marketing';
    case Automation = 'automation';
    case AI = 'ai';

    public function label(): string
    {
        return match ($this) {
            self::Finance => 'Finance (devis, factures, dépenses)',
            self::Marketing => 'Marketing (campagnes email)',
            self::Automation => 'Automatisations',
            self::AI => 'Assistant IA',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(fn (self $f): string => $f->value, self::cases());
    }
}
