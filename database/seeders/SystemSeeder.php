<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Core\SaaS\Models\Plan;
use App\Core\Security\DefaultRoles;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * Données SYSTÈME (obligatoires en production) : permissions globales
 * et plans d'abonnement. Jamais de données fictives ici (CDC §23).
 */
class SystemSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (DefaultRoles::PERMISSIONS as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        foreach ([
            ['name' => 'Starter', 'slug' => 'starter', 'price' => '0.000', 'limits' => ['users' => 3, 'events_per_month' => 5]],
            ['name' => 'Pro', 'slug' => 'pro', 'price' => '99.000', 'limits' => ['users' => 15, 'events_per_month' => 50]],
            ['name' => 'Enterprise', 'slug' => 'enterprise', 'price' => '299.000', 'limits' => ['users' => null, 'events_per_month' => null]],
        ] as $plan) {
            Plan::query()->updateOrCreate(
                ['slug' => $plan['slug']],
                [...$plan, 'currency' => 'TND', 'is_active' => true],
            );
        }

        // Devises de la plateforme (CDC §9.3) — table globale
        foreach ([
            ['code' => 'TND', 'name' => 'Dinar tunisien', 'decimals' => 3],
            ['code' => 'EUR', 'name' => 'Euro', 'decimals' => 2],
            ['code' => 'USD', 'name' => 'Dollar américain', 'decimals' => 2],
        ] as $currency) {
            DB::table('currencies')->updateOrInsert(
                ['code' => $currency['code']],
                [...$currency, 'created_at' => now(), 'updated_at' => now()],
            );
        }
    }
}
