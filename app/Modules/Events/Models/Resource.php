<?php

declare(strict_types=1);

namespace App\Modules\Events\Models;

use App\Core\Tenancy\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Ressource interne réservable (véhicule, sonorisation, matériel…).
 *
 * @property int $id
 * @property int $tenant_id
 * @property string $name
 * @property string|null $category
 * @property string|null $description
 * @property bool $is_active
 */
class Resource extends Model
{
    use BelongsToTenant;
    use SoftDeletes;

    protected $fillable = ['name', 'category', 'description', 'is_active'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<EventResource, $this>
     */
    public function reservations(): HasMany
    {
        return $this->hasMany(EventResource::class, 'resource_id');
    }
}
