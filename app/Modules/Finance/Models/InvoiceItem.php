<?php

declare(strict_types=1);

namespace App\Modules\Finance\Models;

use App\Core\Tenancy\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $tenant_id
 * @property int $invoice_id
 * @property string $label
 * @property string|null $description
 * @property numeric-string $quantity
 * @property numeric-string $unit_price
 * @property numeric-string $line_total
 * @property int $position
 */
class InvoiceItem extends Model
{
    use BelongsToTenant;

    protected $fillable = ['label', 'description', 'quantity', 'unit_price', 'line_total', 'position'];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
            'unit_price' => 'decimal:3',
            'line_total' => 'decimal:3',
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
