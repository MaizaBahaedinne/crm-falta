<?php

declare(strict_types=1);

namespace App\Core\SaaS\Exceptions;

use App\Core\SaaS\Enums\Quota;
use RuntimeException;

/**
 * Levée quand une action dépasserait un quota du plan. Rendue en toast
 * d'erreur (requêtes Inertia) ou en 403 JSON (voir bootstrap/app.php).
 */
class QuotaExceededException extends RuntimeException
{
    public function __construct(
        public readonly Quota $quota,
        public readonly int $limit,
        public readonly ?string $planName,
    ) {
        parent::__construct(sprintf(
            'Quota atteint : %s (%d inclus dans le plan %s). Passez à un plan supérieur depuis la page Abonnement.',
            mb_strtolower($quota->label()),
            $limit,
            $planName ?? 'actuel',
        ));
    }
}
