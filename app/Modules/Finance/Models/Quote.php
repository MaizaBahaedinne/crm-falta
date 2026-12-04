<?php

declare(strict_types=1);

namespace App\Modules\Finance\Models;

use App\Core\Tenancy\Concerns\BelongsToTenant;
use App\Modules\CRM\Models\Client;
use App\Modules\CRM\Models\Opportunity;
use App\Modules\Events\Models\Event;
use App\Modules\Finance\Enums\QuoteStatus;
use Database\Factories\QuoteFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Devis (CDC §9.1) — montants en DECIMAL, taux de change historisé,
 * version figée à l'acceptation (accepted_snapshot).
 *
 * @property int $id
 * @property int $tenant_id
 * @property string $reference
 * @property int $version
 * @property int|null $parent_quote_id
 * @property int $client_id
 * @property int|null $event_id
 * @property int|null $opportunity_id
 * @property QuoteStatus $status
 * @property string $currency
 * @property numeric-string $exchange_rate
 * @property numeric-string $tax_rate
 * @property numeric-string $discount_amount
 * @property numeric-string $subtotal
 * @property numeric-string $tax_amount
 * @property numeric-string $total
 * @property Carbon|null $valid_until
 * @property Carbon|null $accepted_at
 * @property array<string, mixed>|null $accepted_snapshot
 * @property string|null $notes
 */
class Quote extends Model
{
    use BelongsToTenant;

    /** @use HasFactory<QuoteFactory> */
    use HasFactory;

    use LogsActivity;
    use SoftDeletes;

    protected $fillable = [
        'client_id', 'event_id', 'opportunity_id', 'currency', 'exchange_rate',
        'tax_rate', 'discount_amount', 'valid_until', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'status' => QuoteStatus::class,
            'exchange_rate' => 'decimal:8',
            'tax_rate' => 'decimal:2',
            'discount_amount' => 'decimal:3',
            'subtotal' => 'decimal:3',
            'tax_amount' => 'decimal:3',
            'total' => 'decimal:3',
            'valid_until' => 'date',
            'accepted_at' => 'datetime',
            'accepted_snapshot' => 'array',
        ];
    }

    protected static function newFactory(): QuoteFactory
    {
        return QuoteFactory::new();
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    /**
     * @return HasMany<QuoteItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(QuoteItem::class)->orderBy('position');
    }

    /**
     * @return BelongsTo<Client, $this>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * @return BelongsTo<Event, $this>
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /**
     * @return BelongsTo<Opportunity, $this>
     */
    public function opportunity(): BelongsTo
    {
        return $this->belongsTo(Opportunity::class);
    }

    /**
     * @return BelongsTo<Quote, $this>
     */
    public function parentQuote(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_quote_id');
    }
}
