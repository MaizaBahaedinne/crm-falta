<?php

declare(strict_types=1);

namespace App\Modules\Automation\Models;

use App\Core\Tenancy\Concerns\BelongsToTenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * Tâche interne (CDC §17 "tasks") — créée manuellement ou par une
 * règle d'automatisation.
 *
 * @property int $id
 * @property int $tenant_id
 * @property string $title
 * @property int|null $assignee_id
 * @property Carbon|null $due_date
 * @property string $status
 */
class Task extends Model
{
    use BelongsToTenant;

    public const STATUS_TODO = 'todo';

    public const STATUS_DONE = 'done';

    protected $fillable = ['title', 'assignee_id', 'due_date', 'status', 'related_type', 'related_id'];

    protected function casts(): array
    {
        return [
            'due_date' => 'date',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function related(): MorphTo
    {
        return $this->morphTo();
    }
}
