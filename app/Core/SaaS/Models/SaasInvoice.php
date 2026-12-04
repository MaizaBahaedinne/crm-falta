<?php

declare(strict_types=1);

namespace App\Core\SaaS\Models;

use App\Core\Tenancy\Models\Tenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Facture de la plateforme à une agence (abonnement). Donnée plateforme :
 * aucun scope tenant automatique, toujours filtrer explicitement.
 *
 * @property int $id
 * @property int $tenant_id
 * @property int|null $subscription_id
 * @property string $number
 * @property string $plan_name
 * @property Carbon $period_start
 * @property Carbon $period_end
 * @property numeric-string $amount
 * @property numeric-string $tax_rate
 * @property numeric-string $tax_amount
 * @property numeric-string $stamp_duty
 * @property numeric-string $total
 * @property string $currency
 * @property string $status
 * @property Carbon $issued_at
 * @property Carbon $due_at
 * @property Carbon|null $paid_at
 * @property string|null $payment_method
 * @property string|null $payment_reference
 * @property string|null $notes
 * @property-read Tenant|null $tenant
 */
class SaasInvoice extends Model
{
    use LogsActivity;

    public const STATUS_ISSUED = 'issued';

    public const STATUS_PAID = 'paid';

    public const STATUS_VOID = 'void';

    protected $fillable = [
        'tenant_id', 'subscription_id', 'number', 'plan_name',
        'period_start', 'period_end', 'amount', 'tax_rate', 'tax_amount',
        'stamp_duty', 'total', 'currency', 'status', 'issued_at', 'due_at',
        'paid_at', 'payment_method', 'payment_reference', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'period_end' => 'date',
            'amount' => 'decimal:3',
            'tax_rate' => 'decimal:2',
            'tax_amount' => 'decimal:3',
            'stamp_duty' => 'decimal:3',
            'total' => 'decimal:3',
            'issued_at' => 'date',
            'due_at' => 'date',
            'paid_at' => 'date',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('saas')
            ->logOnly(['status', 'paid_at', 'payment_method', 'payment_reference'])
            ->logOnlyDirty();
    }

    /**
     * @return BelongsTo<Tenant, $this>
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * @return BelongsTo<TenantSubscription, $this>
     */
    public function subscription(): BelongsTo
    {
        return $this->belongsTo(TenantSubscription::class, 'subscription_id');
    }

    public function isOverdue(): bool
    {
        return $this->status === self::STATUS_ISSUED && $this->due_at->lt(today());
    }

    public function statusLabel(): string
    {
        return match (true) {
            $this->status === self::STATUS_PAID => 'Payée',
            $this->status === self::STATUS_VOID => 'Annulée',
            $this->isOverdue() => 'En retard',
            default => 'À payer',
        };
    }
}
