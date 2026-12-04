<?php

declare(strict_types=1);

namespace App\Modules\AI;

use App\Modules\AI\Contracts\AIProvider;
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
    }
}
