<?php

declare(strict_types=1);

namespace App\Modules\Events\Services;

use App\Core\Tenancy\Models\Tenant;
use App\Core\Tenancy\TenantContext;
use App\Modules\Events\Models\EventCategory;
use App\Modules\Events\Models\EventConcept;
use Illuminate\Support\Str;

/**
 * Catalogue par défaut d'un tenant (CDC §8.3) : exemples préchargés,
 * modifiables/archivables sans intervention technique. Idempotent.
 */
class EventsDefaultsService
{
    /** @var array<string, list<string>> catégorie => concepts */
    private const DEFAULT_CATALOG = [
        'Team Building' => [
            'Olympiades', 'Escape Games', 'Carthago Games',
            'Build & Race', 'Pirates des Caraïbes', 'Aventures immersives',
        ],
        'Ateliers' => [
            'Ateliers végétaux', 'Ateliers créatifs',
        ],
    ];

    public function seed(Tenant $tenant): void
    {
        app(TenantContext::class)->runFor($tenant, function (): void {
            foreach (self::DEFAULT_CATALOG as $categoryName => $concepts) {
                $category = EventCategory::query()->firstOrCreate(['name' => $categoryName]);

                foreach ($concepts as $conceptName) {
                    EventConcept::query()->firstOrCreate(
                        ['slug' => Str::slug($conceptName)],
                        [
                            'category_id' => $category->id,
                            'name' => $conceptName,
                            'is_active' => true,
                        ],
                    );
                }
            }
        });
    }
}
