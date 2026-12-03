<?php

declare(strict_types=1);

namespace App\Modules\Events\Models;

use App\Core\Tenancy\Concerns\BelongsToTenant;
use App\Modules\Events\Models\Resource as EventResourceModel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Réservation d'une ressource pour un événement.
 *
 * @property int $id
 * @property int $tenant_id
 * @property int $event_id
 * @property int $resource_id
 * @property int $quantity
 * @property string|null $notes
 */
class EventResource extends Model
{
    use BelongsToTenant;

    protected $fillable = ['event_id', 'resource_id', 'quantity', 'notes'];

    /**
     * @return BelongsTo<Event, $this>
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /**
     * @return BelongsTo<EventResourceModel, $this>
     */
    public function resource(): BelongsTo
    {
        return $this->belongsTo(EventResourceModel::class, 'resource_id');
    }
}
