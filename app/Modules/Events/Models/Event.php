<?php

declare(strict_types=1);

namespace App\Modules\Events\Models;

use App\Core\Tenancy\Concerns\BelongsToTenant;
use App\Models\User;
use App\Modules\CRM\Models\Client;
use App\Modules\CRM\Models\Opportunity;
use App\Modules\Events\Enums\EventStatus;
use Database\Factories\EventFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Fiche événement (CDC §8.1). Référence unique par tenant (EV-AAAA-NNNN).
 * Dépendance assumée vers le module CRM (client, opportunité) —
 * unidirectionnelle : le CRM ne connaît pas Events.
 *
 * @property int $id
 * @property int $tenant_id
 * @property string $reference
 * @property string $title
 * @property int|null $client_id
 * @property int|null $opportunity_id
 * @property int|null $concept_id
 * @property string|null $event_type
 * @property Carbon|null $starts_at
 * @property Carbon|null $ends_at
 * @property string|null $city
 * @property string|null $governorate
 * @property string|null $address
 * @property string|null $venue
 * @property int|null $expected_participants
 * @property int|null $actual_participants
 * @property numeric-string|null $estimated_budget
 * @property numeric-string|null $actual_budget
 * @property int|null $manager_id
 * @property EventStatus $status
 * @property string|null $notes
 */
class Event extends Model
{
    use BelongsToTenant;

    /** @use HasFactory<EventFactory> */
    use HasFactory;

    use LogsActivity;
    use SoftDeletes;

    protected $fillable = [
        'title', 'client_id', 'opportunity_id', 'concept_id', 'event_type',
        'starts_at', 'ends_at', 'city', 'governorate', 'address', 'venue',
        'latitude', 'longitude', 'expected_participants', 'actual_participants',
        'estimated_budget', 'actual_budget', 'manager_id', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'status' => EventStatus::class,
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'estimated_budget' => 'decimal:3',
            'actual_budget' => 'decimal:3',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
        ];
    }

    protected static function newFactory(): EventFactory
    {
        return EventFactory::new();
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    /**
     * @return BelongsTo<Client, $this>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * @return BelongsTo<Opportunity, $this>
     */
    public function opportunity(): BelongsTo
    {
        return $this->belongsTo(Opportunity::class);
    }

    /**
     * @return BelongsTo<EventConcept, $this>
     */
    public function concept(): BelongsTo
    {
        return $this->belongsTo(EventConcept::class, 'concept_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    /**
     * @return HasMany<EventStaff, $this>
     */
    public function staff(): HasMany
    {
        return $this->hasMany(EventStaff::class);
    }

    /**
     * @return HasMany<EventChecklist, $this>
     */
    public function checklists(): HasMany
    {
        return $this->hasMany(EventChecklist::class);
    }

    /**
     * @return HasMany<EventVendor, $this>
     */
    public function vendors(): HasMany
    {
        return $this->hasMany(EventVendor::class);
    }

    /**
     * @return HasMany<EventResource, $this>
     */
    public function resources(): HasMany
    {
        return $this->hasMany(EventResource::class);
    }
}
