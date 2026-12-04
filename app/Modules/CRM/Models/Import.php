<?php

declare(strict_types=1);

namespace App\Modules\CRM\Models;

use App\Core\Tenancy\Concerns\BelongsToTenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Import CSV de données CRM (clients, prospects).
 *
 * Cycle : draft (fichier envoyé, correspondance des colonnes, analyse à
 * blanc) → queued → processing → completed | failed.
 *
 * @property int $id
 * @property int $tenant_id
 * @property int|null $user_id
 * @property string $entity
 * @property string $status
 * @property string $original_name
 * @property string $path
 * @property string|null $errors_path
 * @property string $delimiter
 * @property string $encoding
 * @property list<string> $headers
 * @property array<int|string, string>|null $mapping
 * @property array<string, mixed>|null $options
 * @property array<string, mixed>|null $preview
 * @property int $total_rows
 * @property int $processed_rows
 * @property int $created_count
 * @property int $updated_count
 * @property int $skipped_count
 * @property int $failed_count
 * @property list<array{line: int, messages: list<string>}>|null $errors
 * @property string|null $failure
 * @property Carbon|null $started_at
 * @property Carbon|null $finished_at
 * @property Carbon|null $created_at
 */
class Import extends Model
{
    use BelongsToTenant;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_QUEUED = 'queued';

    public const STATUS_PROCESSING = 'processing';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_FAILED = 'failed';

    public const DUPLICATE_SKIP = 'skip';

    public const DUPLICATE_UPDATE = 'update';

    public const DUPLICATE_CREATE = 'create';

    protected $fillable = [
        'user_id', 'entity', 'status', 'original_name', 'path', 'errors_path',
        'delimiter', 'encoding', 'headers', 'mapping', 'options', 'preview',
        'total_rows', 'processed_rows', 'created_count', 'updated_count',
        'skipped_count', 'failed_count', 'errors', 'failure', 'started_at', 'finished_at',
    ];

    protected function casts(): array
    {
        return [
            'headers' => 'array',
            'mapping' => 'array',
            'options' => 'array',
            'preview' => 'array',
            'errors' => 'array',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isDraft(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    public function isRunning(): bool
    {
        return in_array($this->status, [self::STATUS_QUEUED, self::STATUS_PROCESSING], true);
    }
}
