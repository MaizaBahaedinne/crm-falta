<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Core\Tenancy\TenantContext;
use App\Core\Tenancy\TenantService;
use App\Models\User;
use App\Modules\CRM\Models\Client;
use App\Modules\CRM\Models\Lead;
use App\Modules\CRM\Models\Opportunity;
use App\Modules\CRM\Models\Pipeline;
use App\Modules\Events\Models\Event;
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
            $tenant = app(TenantService::class)->createTenant('Falta Agency', $owner);

            app(TenantContext::class)->runFor($tenant, function () use ($owner): void {
                $clients = Client::factory()->count(5)->create(['owner_id' => $owner->id]);
                Lead::factory()->count(4)->create(['owner_id' => $owner->id]);

                $pipeline = Pipeline::default();
                if ($pipeline !== null) {
                    $stages = $pipeline->stages()->get();
                    foreach ($clients->take(3) as $i => $client) {
                        Opportunity::factory()->create([
                            'pipeline_id' => $pipeline->id,
                            'stage_id' => $stages[$i % 5]->id,
                            'client_id' => $client->id,
                            'owner_id' => $owner->id,
                        ]);
                    }
                }

                foreach ($clients->take(3) as $client) {
                    Event::factory()->create([
                        'client_id' => $client->id,
                        'manager_id' => $owner->id,
                    ]);
                }
            });
        }
    }
}
