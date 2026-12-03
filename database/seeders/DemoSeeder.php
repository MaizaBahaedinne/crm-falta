<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Core\Tenancy\TenantService;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Données de DÉMONSTRATION — environnements local/staging uniquement,
 * jamais en production (CDC §23).
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->warn('DemoSeeder ignoré en production.');

            return;
        }

        $superAdmin = User::query()->updateOrCreate(
            ['email' => 'admin@falta.local'],
            ['name' => 'Super Admin', 'password' => 'password'],
        );
        $superAdmin->forceFill(['is_super_admin' => true, 'email_verified_at' => now()])->save();

        $owner = User::query()->updateOrCreate(
            ['email' => 'owner@falta.local'],
            ['name' => 'Falta Owner', 'password' => 'password'],
        );
        $owner->forceFill(['email_verified_at' => now()])->save();

        if ($owner->tenants()->count() === 0) {
            app(TenantService::class)->createTenant('Falta Agency', $owner);
        }
    }
}
