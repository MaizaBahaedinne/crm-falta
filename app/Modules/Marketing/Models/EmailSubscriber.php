<?php

declare(strict_types=1);

namespace App\Modules\Marketing\Models;

use App\Core\Tenancy\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Abonné email (CDC §11.1). La désinscription est définitive tant que
 * la personne ne se réinscrit pas explicitement (consentement).
 *
 * @property int $id
 * @property int $tenant_id
 * @property string $email
 * @property string|null $name
 * @property int|null $client_id
 * @property int|null $lead_id
 * @property string $token
 * @property Carbon|null $unsubscribed_at
 */
class EmailSubscriber extends Model
{
    use BelongsToTenant;

    protected $fillable = ['email', 'name', 'client_id', 'lead_id'];

    protected function casts(): array
    {
        return [
            'unsubscribed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $subscriber): void {
            if (($subscriber->getAttribute('token') ?? '') === '') {
                $subscriber->token = Str::random(48);
            }
        });
    }

    public function isSubscribed(): bool
    {
        return $this->unsubscribed_at === null;
    }
}
