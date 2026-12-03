<?php

declare(strict_types=1);

namespace App\Core\Tenancy;

use App\Core\Tenancy\Models\Tenant;
use RuntimeException;

/**
 * Détient le tenant courant pour la durée de la requête ou du job.
 * Enregistré en singleton ; ne jamais résoudre le tenant depuis une
 * donnée fournie par le client HTTP.
 */
class TenantContext
{
    private ?Tenant $tenant = null;

    public function set(Tenant $tenant): void
    {
        $this->tenant = $tenant;
    }

    public function forget(): void
    {
        $this->tenant = null;
    }

    public function has(): bool
    {
        return $this->tenant !== null;
    }

    public function tenant(): Tenant
    {
        if ($this->tenant === null) {
            throw new RuntimeException('Aucun tenant dans le contexte courant.');
        }

        return $this->tenant;
    }

    public function tenantOrNull(): ?Tenant
    {
        return $this->tenant;
    }

    public function id(): int
    {
        return (int) $this->tenant()->getKey();
    }

    /**
     * Exécute une closure dans le contexte d'un tenant donné puis restaure
     * le contexte précédent (utilisé par les jobs et les commandes).
     *
     * @template TReturn
     *
     * @param  callable(): TReturn  $callback
     * @return TReturn
     */
    public function runFor(Tenant $tenant, callable $callback): mixed
    {
        $previous = $this->tenant;
        $this->tenant = $tenant;

        try {
            return $callback();
        } finally {
            $this->tenant = $previous;
        }
    }
}
