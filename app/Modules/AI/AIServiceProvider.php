<?php

declare(strict_types=1);

namespace App\Modules\AI;

use App\Core\SaaS\Enums\Quota;
use App\Core\SaaS\Services\Entitlements;
use App\Core\Tenancy\Models\Tenant;
use App\Modules\AI\Contracts\AIProvider;
use App\Modules\AI\Models\AiInteraction;
use App\Modules\AI\Providers\AnthropicProvider;
use Illuminate\Support\ServiceProvider;

class AIServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Fournisseur interchangeable (CDC §14) : seule cette liaison
        // change pour brancher un autre fournisseur.
        $this->app->bind(AIProvider::class, AnthropicProvider::class);
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/routes.php');

        // Quota « requêtes IA par jour » (phase 8).
        $this->app->make(Entitlements::class)->registerUsage(
            Quota::AiRequestsPerDay,
            fn (Tenant $tenant): int => AiInteraction::query()->withoutGlobalScopes()
                ->where('tenant_id', $tenant->id)
                ->where('created_at', '>=', today())
                ->count(),
        );
    }
}
