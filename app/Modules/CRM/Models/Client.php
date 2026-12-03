<?php

declare(strict_types=1);

namespace App\Modules\CRM\Models;

use App\Core\Tenancy\Concerns\BelongsToTenant;
use App\Models\User;
use Database\Factories\ClientFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * @property int $id
 * @property int $tenant_id
 * @property string $type
 * @property string $name
 * @property string|null $trade_name
 * @property string|null $tax_id
 * @property string|null $sector
 * @property string|null $email
 * @property string|null $phone
 * @property string|null $address
 * @property string|null $governorate
 * @property string|null $city
 * @property string|null $website
 * @property int|null $lead_source_id
 * @property int|null $owner_id
 * @property string $status
 * @property string|null $notes
 */
class Client extends Model
{
    use BelongsToTenant;

    /** @use HasFactory<ClientFactory> */
    use HasFactory;

    use LogsActivity;
    use SoftDeletes;

    public const TYPE_COMPANY = 'company';

    public const TYPE_INDIVIDUAL = 'individual';

    public const STATUSES = ['active', 'inactive', 'archived'];

    protected $fillable = [
        'type', 'name', 'trade_name', 'tax_id', 'sector', 'email', 'phone',
        'address', 'governorate', 'city', 'website', 'lead_source_id',
        'owner_id', 'status', 'notes',
    ];

    protected static function newFactory(): ClientFactory
    {
        return ClientFactory::new();
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    /**
     * @return HasMany<ClientContact, $this>
     */
    public function contacts(): HasMany
    {
        return $this->hasMany(ClientContact::class);
    }

    /**
     * @return HasMany<Opportunity, $this>
     */
    public function opportunities(): HasMany
    {
        return $this->hasMany(Opportunity::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /**
     * @return BelongsTo<LeadSource, $this>
     */
    public function leadSource(): BelongsTo
    {
        return $this->belongsTo(LeadSource::class);
    }
}
