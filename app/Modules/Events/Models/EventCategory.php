<?php

declare(strict_types=1);

namespace App\Modules\Events\Models;

use App\Core\Tenancy\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $tenant_id
 * @property string $name
 */
class EventCategory extends Model
{
    use BelongsToTenant;

    protected $fillable = ['name'];

    /**
     * @return HasMany<EventConcept, $this>
     */
    public function concepts(): HasMany
    {
        return $this->hasMany(EventConcept::class, 'category_id');
    }
}
