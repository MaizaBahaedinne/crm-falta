<?php

declare(strict_types=1);

namespace App\Modules\Events\Models;

use App\Core\Tenancy\Concerns\BelongsToTenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Affectation d'un collaborateur à un événement.
 *
 * @property int $id
 * @property int $tenant_id
 * @property int $event_id
 * @property int $user_id
 * @property string|null $role
 */
class EventStaff extends Model
{
    use BelongsToTenant;

    protected $table = 'event_staff';

    protected $fillable = ['event_id', 'user_id', 'role'];

    /**
     * @return BelongsTo<Event, $this>
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
