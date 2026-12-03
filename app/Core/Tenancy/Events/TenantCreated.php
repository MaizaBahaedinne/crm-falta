<?php

declare(strict_types=1);

namespace App\Core\Tenancy\Events;

use App\Core\Tenancy\Models\Tenant;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Émis après le provisionnement d'une agence. Les modules métier écoutent
 * cet événement pour créer leurs données par défaut (pipeline, sources…)
 * sans que le Core ne dépende d'eux.
 */
class TenantCreated
{
    use Dispatchable;

    public function __construct(public readonly Tenant $tenant) {}
}
