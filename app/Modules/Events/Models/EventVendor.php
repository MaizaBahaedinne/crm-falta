<?php

declare(strict_types=1);

namespace App\Modules\Events\Models;

use App\Core\Tenancy\Concerns\BelongsToTenant;
use App\Modules\Vendors\Models\Vendor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Prestation d'un prestataire sur un événement : service, coût et
 * notation interne (historique des prestations, CDC §10).
 *
 * @property int $id
 * @property int $tenant_id
 * @property int $event_id
 * @property int $vendor_id
 * @property string|null $service
 * @property numeric-string|null $cost
 * @property int|null $rating
 * @property string|null $notes
 */
class EventVendor extends Model
{
    use BelongsToTenant;

    protected $table = 'event_vendors';

    protected $fillable = ['event_id', 'vendor_id', 'service', 'cost', 'rating', 'notes'];

    protected function casts(): array
    {
        return [
            'cost' => 'decimal:3',
        ];
    }

    /**
     * @return BelongsTo<Event, $this>
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /**
     * @return BelongsTo<Vendor, $this>
     */
    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }
}
