<?php

declare(strict_types=1);

namespace App\Core\SaaS\Models;

use App\Core\SaaS\Enums\Feature;
use App\Core\SaaS\Enums\Quota;
use Database\Factories\PlanFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Plan commercial (CDC §21) : prix mensuel HT, modules inclus, quotas,
 * durée d'essai.
 *
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property string|null $description
 * @property numeric-string $price
 * @property string $currency
 * @property array<string, int|null>|null $limits
 * @property list<string>|null $features
 * @property int $trial_days
 * @property int $sort_order
 * @property bool $is_active
 */
class Plan extends Model
{
    /** @use HasFactory<PlanFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'price',
        'currency',
        'limits',
        'features',
        'trial_days',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            // TND : 3 décimales (millimes)
            'price' => 'decimal:3',
            'limits' => 'array',
            'features' => 'array',
            'trial_days' => 'integer',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    protected static function newFactory(): PlanFactory
    {
        return PlanFactory::new();
    }

    /**
     * @return HasMany<TenantSubscription, $this>
     */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(TenantSubscription::class);
    }

    /** null = illimité. */
    public function limit(Quota|string $key): ?int
    {
        $key = $key instanceof Quota ? $key->value : $key;
        $value = ($this->limits ?? [])[$key] ?? null;

        return $value === null ? null : (int) $value;
    }

    public function hasFeature(Feature $feature): bool
    {
        return in_array($feature->value, $this->features ?? [], true);
    }

    public function isFree(): bool
    {
        return bccomp($this->price, '0', 3) === 0;
    }
}
