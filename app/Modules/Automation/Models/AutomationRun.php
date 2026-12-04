<?php

declare(strict_types=1);

namespace App\Modules\Automation\Models;

use App\Core\Tenancy\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Historique d'exécution d'une règle (CDC §13 : historique, erreurs,
 * tentatives de reprise).
 *
 * @property int $id
 * @property int $tenant_id
 * @property int $rule_id
 * @property string $trigger
 * @property string $subject_type
 * @property int $subject_id
 * @property string $status
 * @property int $attempts
 * @property string|null $output
 * @property string|null $error
 */
class AutomationRun extends Model
{
    use BelongsToTenant;

    public const STATUS_PENDING = 'pending';

    public const STATUS_SUCCESS = 'success';

    public const STATUS_FAILED = 'failed';

    public const STATUS_SKIPPED = 'skipped';

    protected $fillable = [
        'rule_id', 'trigger', 'subject_type', 'subject_id',
        'status', 'attempts', 'output', 'error',
    ];

    /**
     * @return BelongsTo<AutomationRule, $this>
     */
    public function rule(): BelongsTo
    {
        return $this->belongsTo(AutomationRule::class, 'rule_id');
    }
}
