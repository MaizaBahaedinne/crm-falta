<?php

declare(strict_types=1);

namespace App\Modules\Finance\Models;

use App\Core\Tenancy\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Paiement encaissé. Jamais supprimé (CDC §17) : pas de soft delete ni
 * de route de suppression — une erreur se corrige par un avoir.
 *
 * @property int $id
 * @property int $tenant_id
 * @property int $invoice_id
 * @property numeric-string $amount
 * @property string|null $method
 * @property string|null $reference
 * @property Carbon $paid_at
 * @property string|null $notes
 */
class Payment extends Model
{
    use BelongsToTenant;

    protected $fillable = ['invoice_id', 'amount', 'method', 'reference', 'paid_at', 'notes'];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:3',
            'paid_at' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Invoice, $this>
     */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }
}
