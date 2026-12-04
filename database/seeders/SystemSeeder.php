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

        // Plans commerciaux (phase 8). Création si absents ; sur un plan
        // existant, seuls les champs de la phase 8 jamais renseignés sont
        // complétés : les réglages faits par le Super Admin sont conservés.
        foreach ([
            [
                'name' => 'Starter', 'slug' => 'starter', 'price' => '0.000', 'sort_order' => 1, 'trial_days' => 0,
                'description' => 'Pour démarrer : CRM, événements et finance essentielle.',
                'features' => ['finance'],
                'limits' => ['users' => 3, 'events_per_month' => 5, 'ai_requests_per_day' => 0, 'emails_per_month' => 0],
            ],
            [
                'name' => 'Pro', 'slug' => 'pro', 'price' => '99.000', 'sort_order' => 2, 'trial_days' => 14,
                'description' => 'Toute la plateforme pour une agence en croissance.',
                'features' => ['finance', 'marketing', 'automation', 'ai'],
                'limits' => ['users' => 15, 'events_per_month' => 50, 'ai_requests_per_day' => 20, 'emails_per_month' => 5000],
            ],
            [
                'name' => 'Enterprise', 'slug' => 'enterprise', 'price' => '299.000', 'sort_order' => 3, 'trial_days' => 0,
                'description' => 'Équipes illimitées et volumes élevés.',
                'features' => ['finance', 'marketing', 'automation', 'ai'],
                'limits' => ['users' => null, 'events_per_month' => null, 'ai_requests_per_day' => 100, 'emails_per_month' => 50000],
            ],
        ] as $plan) {
            $existing = Plan::query()->where('slug', $plan['slug'])->first();

            if ($existing === null) {
                Plan::query()->create([...$plan, 'currency' => 'TND', 'is_active' => true]);
            } elseif ($existing->features === null) {
                $existing->update([
                    'description' => $existing->description ?? $plan['description'],
                    'features' => $plan['features'],
                    'trial_days' => $plan['trial_days'],
                    'sort_order' => $plan['sort_order'],
                    'limits' => [...$plan['limits'], ...($existing->limits ?? [])],
                ]);
            }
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
