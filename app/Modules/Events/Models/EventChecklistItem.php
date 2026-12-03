<?php

declare(strict_types=1);

namespace App\Modules\Events\Models;

use App\Core\Tenancy\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $tenant_id
 * @property int $checklist_id
 * @property string $label
 * @property bool $is_done
 * @property int $position
 */
class EventChecklistItem extends Model
{
    use BelongsToTenant;

    protected $fillable = ['checklist_id', 'label', 'is_done', 'position'];

    protected function casts(): array
    {
        return [
            'is_done' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<EventChecklist, $this>
     */
    public function checklist(): BelongsTo
    {
        return $this->belongsTo(EventChecklist::class, 'checklist_id');
    }
}
