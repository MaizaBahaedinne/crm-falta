<?php

declare(strict_types=1);

namespace App\Providers;

use App\Core\SaaS\Console\RunSaasBillingCommand;
use App\Core\SaaS\Services\Entitlements;
use App\Core\Security\Console\SyncTenantRolesCommand;
use App\Core\Tenancy\Models\Tenant;
use App\Core\Tenancy\Policies\TenantPolicy;
use App\Core\Tenancy\TenantContext;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class TenancyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(TenantContext::class);
        // Registre des compteurs de quotas (alimenté par les modules) ;
        // le cache d'abonnement est vidé à chaque requête (IdentifyTenant).
        $this->app->singleton(Entitlements::class);
    }

    public function boot(): void
    {
        Gate::policy(Tenant::class, TenantPolicy::class);

        // Espace plateforme : réservé aux Super Admin SaaS.
        Gate::define('access-saas', fn (User $user): bool => $user->isSuperAdmin());

        // Le Super Admin SaaS administre la PLATEFORME, pas le métier des
        // tenants : pas de Gate::before global (CDC §21 — pas d'accès métier
        // illimité et invisible aux données des clients).

        if ($this->app->runningInConsole()) {
            $this->commands([SyncTenantRolesCommand::class, RunSaasBillingCommand::class]);
        }
    }
}
