<?php

declare(strict_types=1);

namespace App\Modules\Finance\Models;

use App\Core\Tenancy\Concerns\BelongsToTenant;
use App\Modules\CRM\Models\Client;
use App\Modules\Events\Models\Event;
use App\Modules\Finance\Enums\InvoiceStatus;
use Database\Factories\InvoiceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Facture / avoir (CDC §9.2) : numérotation configurable par tenant,
 * paiements partiels, solde ; les données financières ne se suppriment
 * jamais (soft delete, pas de route de suppression après émission).
 *
 * @property int $id
 * @property int $tenant_id
 * @property string $reference
 * @property string $type
 * @property int|null $parent_invoice_id
 * @property int $client_id
 * @property int|null $event_id
 * @property int|null $quote_id
 * @property InvoiceStatus $status
 * @property Carbon|null $issue_date
 * @property Carbon|null $due_date
 * @property string $currency
 * @property numeric-string $exchange_rate
 * @property numeric-string $tax_rate
 * @property numeric-string $discount_amount
 * @property numeric-string $subtotal
 * @property numeric-string $tax_amount
 * @property numeric-string $total
 * @property numeric-string $paid_amount
 * @property string|null $notes
 */
class Invoice extends Model
{
    use BelongsToTenant;

    /** @use HasFactory<InvoiceFactory> */
    use HasFactory;

    use LogsActivity;
    use SoftDeletes;

    public const TYPE_INVOICE = 'invoice';

    public const TYPE_CREDIT_NOTE = 'credit_note';

    protected $fillable = [
        'client_id', 'event_id', 'quote_id', 'currency', 'exchange_rate',
        'tax_rate', 'discount_amount', 'issue_date', 'due_date', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'status' => InvoiceStatus::class,
            'issue_date' => 'date',
            'due_date' => 'date',
            'exchange_rate' => 'decimal:8',
            'tax_rate' => 'decimal:2',
            'discount_amount' => 'decimal:3',
            'subtotal' => 'decimal:3',
            'tax_amount' => 'decimal:3',
            'total' => 'decimal:3',
            'paid_amount' => 'decimal:3',
        ];
    }

    protected static function newFactory(): InvoiceFactory
    {
        return InvoiceFactory::new();
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    /**
     * @return numeric-string
     */
    public function balance(): string
    {
        return bcsub($this->total, $this->paid_amount, 3);
    }

    /**
     * @return HasMany<InvoiceItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class)->orderBy('position');
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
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
     * @return BelongsTo<Quote, $this>
     */
    public function quote(): BelongsTo
    {
        return $this->belongsTo(Quote::class);
    }
}
