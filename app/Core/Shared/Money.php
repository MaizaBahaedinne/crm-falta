<?php

declare(strict_types=1);

namespace App\Core\Shared;

/**
 * Normalisation des montants pour bcmath : garantit une numeric-string
 * à l'échelle demandée (3 décimales = millimes TND par défaut).
 * Jamais de float dans les calculs financiers (CDC §9.3).
 */
final class Money
{
    /**
     * @return numeric-string
     */
    public static function of(mixed $value, int $scale = 3): string
    {
        if (is_string($value) && is_numeric($value)) {
            /** @var numeric-string $value */
            return bcadd($value, '0', $scale);
        }

        if (is_int($value) || is_float($value)) {
            /** @var numeric-string $formatted */
            $formatted = sprintf('%.'.$scale.'F', $value);

            return $formatted;
        }

        throw new \InvalidArgumentException('Montant invalide : '.var_export($value, true));
    }
}
