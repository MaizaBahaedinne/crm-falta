<?php

declare(strict_types=1);

namespace App\Modules\CRM\Services;

use App\Core\Tenancy\Models\Tenant;
use App\Core\Tenancy\TenantContext;
use App\Modules\CRM\Models\LeadSource;
use App\Modules\CRM\Models\Pipeline;

/**
 * Données CRM par défaut d'un tenant : pipeline commercial (8 étapes du
 * CDC §7.3) et sources d'acquisition. Idempotent.
 */
class CrmDefaultsService
{
    /** @var list<array{name: string, is_won?: bool, is_lost?: bool}> */
    private const DEFAULT_STAGES = [
        ['name' => 'Nouveau prospect'],
        ['name' => 'Contact établi'],
        ['name' => 'Besoin identifié'],
        ['name' => 'Proposition en préparation'],
        ['name' => 'Devis envoyé'],
        ['name' => 'Négociation'],
        ['name' => 'Gagné', 'is_won' => true],
        ['name' => 'Perdu', 'is_lost' => true],
    ];

    private const DEFAULT_SOURCES = [
        'Site web', 'Réseaux sociaux', 'Recommandation', 'Appel entrant',
        'Salon / Événement', 'Prospection',
    ];

    public function seed(Tenant $tenant): void
    {
        app(TenantContext::class)->runFor($tenant, function (): void {
            $pipeline = Pipeline::query()->firstOrCreate(
                ['is_default' => true],
                ['name' => 'Pipeline commercial'],
            );

            if ($pipeline->stages()->count() === 0) {
                foreach (self::DEFAULT_STAGES as $position => $stage) {
                    $pipeline->stages()->create([
                        'name' => $stage['name'],
                        'position' => $position,
                        'is_won' => $stage['is_won'] ?? false,
                        'is_lost' => $stage['is_lost'] ?? false,
                    ]);
                }
            }

            foreach (self::DEFAULT_SOURCES as $source) {
                LeadSource::query()->firstOrCreate(['name' => $source]);
            }
        });
    }
}
