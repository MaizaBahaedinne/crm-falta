<?php

declare(strict_types=1);

namespace App\Modules\Events\Models;

use App\Core\Tenancy\Concerns\BelongsToTenant;
use Database\Factories\EventConceptFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Concept du catalogue (CDC §8.3) — administrable sans intervention
 * technique, archivable via is_active.
 *
 * @property int $id
 * @property int $tenant_id
 * @property int|null $category_id
 * @property string $name
 * @property string $slug
 * @property string|null $description
 * @property int|null $duration_minutes
 * @property int|null $capacity_min
 * @property int|null $capacity_max
 * @property string|null $base_cost
 * @property string|null $suggested_price
 * @property int|null $required_staff
 * @property string|null $requirements
 * @property string|null $conditions
 * @property bool $is_active
 */
class EventConcept extends Model
{
    use BelongsToTenant;

    /** @use HasFactory<EventConceptFactory> */
    use HasFactory;

    protected $fillable = [
        'category_id', 'name', 'slug', 'description', 'duration_minutes',
        'capacity_min', 'capacity_max', 'base_cost', 'suggested_price',
        'required_staff', 'requirements', 'conditions', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'base_cost' => 'decimal:3',
            'suggested_price' => 'decimal:3',
            'is_active' => 'boolean',
        ];
    }

    protected static function newFactory(): EventConceptFactory
    {
        return EventConceptFactory::new();
    }

    /**
     * @return BelongsTo<EventCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(EventCategory::class, 'category_id');
    }
}
