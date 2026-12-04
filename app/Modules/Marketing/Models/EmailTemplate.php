<?php

declare(strict_types=1);

namespace App\Modules\Marketing\Models;

use App\Core\Tenancy\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $tenant_id
 * @property string $name
 * @property string $subject
 * @property string $body
 */
class EmailTemplate extends Model
{
    use BelongsToTenant;

    protected $fillable = ['name', 'subject', 'body'];
}
