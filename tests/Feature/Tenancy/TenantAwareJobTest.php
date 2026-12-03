<?php

declare(strict_types=1);

use App\Core\Shared\Jobs\TenantAwareJob;
use App\Core\Tenancy\Models\Tenant;
use App\Core\Tenancy\TenantContext;

class ContextProbeJob extends TenantAwareJob
{
    public static ?int $observedTenantId = null;

    protected function handleForTenant(): void
    {
        self::$observedTenantId = app(TenantContext::class)->id();
    }
}

afterEach(function () {
    ContextProbeJob::$observedTenantId = null;
    app(TenantContext::class)->forget();
});

it('restaure le contexte tenant à l\'exécution du job', function () {
    $tenant = Tenant::factory()->create();

    app(TenantContext::class)->runFor($tenant, function (): void {
        dispatch_sync(new ContextProbeJob);
    });

    expect(ContextProbeJob::$observedTenantId)->toBe($tenant->id);
});

it('conserve le tenant d\'origine même si le contexte a changé entre temps', function () {
    $origin = Tenant::factory()->create();
    $other = Tenant::factory()->create();
    $context = app(TenantContext::class);

    // Le job est construit (et donc capturé) dans le contexte d'origine…
    $job = $context->runFor($origin, fn () => new ContextProbeJob);

    // …puis exécuté alors que le contexte courant est un autre tenant
    // (cas réel : worker Horizon qui enchaîne les jobs de plusieurs tenants).
    $context->runFor($other, fn () => $job->handle());

    expect(ContextProbeJob::$observedTenantId)->toBe($origin->id);
});

it('refuse d\'être dispatché sans tenant courant', function () {
    new ContextProbeJob;
})->throws(RuntimeException::class);
