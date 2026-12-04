<?php

declare(strict_types=1);

namespace App\Modules\Finance\Models;

use App\Core\Tenancy\Concerns\BelongsToTenant;
use App\Modules\Events\Models\Event;
use App\Modules\Vendors\Models\Vendor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * Dépense (CDC §9) : engagée (committed) ou payée (paid) — la distinction
 * alimente la rentabilité (CDC §9.4).
 *
 * @property int $id
 * @property int $tenant_id
 * @property int|null $event_id
 * @property int|null $vendor_id
 * @property string|null $category
 * @property string $label
 * @property numeric-string $amount
 * @property string $currency
 * @property numeric-string $exchange_rate
 * @property string $status
 * @property Carbon|null $spent_at
 * @property string|null $notes
 */
class Expense extends Model
{
    use BelongsToTenant;
    use SoftDeletes;

    public const STATUS_COMMITTED = 'committed';

    public const STATUS_PAID = 'paid';

    protected $fillable = [
        'event_id', 'vendor_id', 'category', 'label', 'amount', 'currency',
        'exchange_rate', 'status', 'spent_at', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:3',
            'exchange_rate' => 'decimal:8',
            'spent_at' => 'date',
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
