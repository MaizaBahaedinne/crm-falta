<?php

declare(strict_types=1);

namespace App\Modules\AI\Models;

use App\Core\Tenancy\Concerns\BelongsToTenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Journal des interactions IA (CDC §14 : journalisation, coûts, limites).
 *
 * @property int $id
 * @property int $tenant_id
 * @property int|null $user_id
 * @property string $feature
 * @property string $prompt
 * @property string|null $response
 * @property string|null $model
 * @property int|null $input_tokens
 * @property int|null $output_tokens
 * @property string $status
 * @property string|null $error
 */
class AiInteraction extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'user_id', 'feature', 'prompt', 'response', 'model',
        'input_tokens', 'output_tokens', 'status', 'error',
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
