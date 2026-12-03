<?php

declare(strict_types=1);

namespace App\Core\SaaS\Http\Controllers;

use App\Core\Tenancy\Models\Tenant;
use App\Models\User;
use Inertia\Inertia;
use Inertia\Response;

class SaasDashboardController
{
    public function __invoke(): Response
    {
        return Inertia::render('saas/Dashboard', [
            'stats' => [
                'tenants' => Tenant::query()->count(),
                'activeTenants' => Tenant::query()->where('status', Tenant::STATUS_ACTIVE)->count(),
                'users' => User::query()->count(),
            ],
        ]);
    }
}
