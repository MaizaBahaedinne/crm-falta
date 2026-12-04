<?php

namespace Tests;

use App\Core\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Laravel\Fortify\Features;
use Spatie\Permission\PermissionRegistrar;

abstract class TestCase extends BaseTestCase
{
    protected function skipUnlessFortifyHas(string $feature, ?string $message = null): void
    {
        if (! Features::enabled($feature)) {
            $this->markTestSkipped($message ?? "Fortify feature [{$feature}] is not enabled.");
        }
    }

    /**
     * Chaque requête HTTP de test part d'un contexte d'agence vide, comme
     * en production : seul le middleware « tenant » peut le remplir. Le
     * contexte de préparation du test (factories…) est restauré ensuite.
     */
    public function call($method, $uri, $parameters = [], $cookies = [], $files = [], $server = [], $content = null)
    {
        $context = $this->app->make(TenantContext::class);
        $registrar = $this->app->make(PermissionRegistrar::class);
        $tenant = $context->tenantOrNull();
        $teamId = $registrar->getPermissionsTeamId();

        $context->forget();
        $registrar->setPermissionsTeamId(null);

        try {
            return parent::call($method, $uri, $parameters, $cookies, $files, $server, $content);
        } finally {
            $tenant !== null ? $context->set($tenant) : $context->forget();
            $registrar->setPermissionsTeamId($teamId);
        }
    }
}
