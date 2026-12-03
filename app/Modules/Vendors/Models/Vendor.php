<?php

declare(strict_types=1);

namespace App\Modules\Vendors\Models;

use App\Core\Tenancy\Concerns\BelongsToTenant;
use Database\Factories\VendorFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Prestataire (CDC §10) : traiteurs, hôtels, transporteurs, photographes,
 * animateurs, fournisseurs, lieux de réception. Notation interne via les
 * prestations (event_vendors.rating).
 *
 * @property int $id
 * @property int $tenant_id
 * @property string $name
 * @property string $type
 * @property string|null $contact_name
 * @property string|null $email
 * @property string|null $phone
 * @property string|null $city
 * @property string|null $notes
 * @property bool $is_active
 */
class Vendor extends Model
{
    use BelongsToTenant;

    /** @use HasFactory<VendorFactory> */
    use HasFactory;

    use LogsActivity;
    use SoftDeletes;

    public const TYPES = [
        'traiteur', 'hotel', 'transporteur', 'photographe',
        'animateur', 'fournisseur', 'lieu',
    ];

    protected $fillable = [
        'name', 'type', 'contact_name', 'email', 'phone', 'city',
        'notes', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    protected static function newFactory(): VendorFactory
    {
        return VendorFactory::new();
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
