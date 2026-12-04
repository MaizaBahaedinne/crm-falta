<?php

declare(strict_types=1);

namespace App\Modules\Automation\Models;

use App\Core\Tenancy\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Règle d'automatisation (CDC §13) : déclencheur → action paramétrée.
 *
 * @property int $id
 * @property int $tenant_id
 * @property string $name
 * @property string $trigger
 * @property array{type: string, params: array<string, mixed>} $action
 * @property int $delay_minutes
 * @property bool $is_active
 */
class AutomationRule extends Model
{
    use BelongsToTenant;

    public const TRIGGERS = [
        'lead.created', 'client.created', 'quote.sent', 'quote.accepted',
        'event.confirmed', 'event.completed', 'payment.received',
        'invoice.overdue', 'event.upcoming',
    ];

    public const ACTIONS = ['email', 'task', 'notify'];

    protected $fillable = ['name', 'trigger', 'action', 'delay_minutes', 'is_active'];

    protected function casts(): array
    {
        return [
            'action' => 'array',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<AutomationRun, $this>
     */
    public function runs(): HasMany
    {
        return $this->hasMany(AutomationRun::class, 'rule_id');
    }
}
