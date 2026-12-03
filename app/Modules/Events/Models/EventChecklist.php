<?php

declare(strict_types=1);

namespace App\Modules\Events\Models;

use App\Core\Tenancy\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $tenant_id
 * @property int $event_id
 * @property string $name
 */
class EventChecklist extends Model
{
    use BelongsToTenant;

    protected $fillable = ['event_id', 'name'];

    /**
     * @return BelongsTo<Event, $this>
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /**
     * @return HasMany<EventChecklistItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(EventChecklistItem::class, 'checklist_id')->orderBy('position');
    }
}
