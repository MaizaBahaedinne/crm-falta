<?php

declare(strict_types=1);

namespace App\Core\Shared;

/**
 * Opération de masse (import CSV…) : pendant son exécution, les effets
 * unitaires déclenchés par les événements de modèle sont suspendus.
 *
 * - les notifications internes (une notification par fiche importée
 *   noierait les destinataires : un récapitulatif est envoyé à la place) ;
 * - les automatisations, sauf si l'utilisateur les a explicitement
 *   demandées (ex. email de bienvenue à chaque prospect importé).
 */
final class BulkOperation
{
    private static int $depth = 0;

    private static bool $automations = true;

    /**
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    public static function run(callable $callback, bool $withAutomations = false): mixed
    {
        $previous = self::$automations;
        self::$depth++;
        self::$automations = $withAutomations;

        try {
            return $callback();
        } finally {
            self::$depth--;
            self::$automations = $previous;
        }
    }

    public static function active(): bool
    {
        return self::$depth > 0;
    }

    public static function mutesNotifications(): bool
    {
        return self::active();
    }

    public static function mutesAutomations(): bool
    {
        return self::active() && ! self::$automations;
    }
}
