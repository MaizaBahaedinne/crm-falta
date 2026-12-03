<?php

declare(strict_types=1);

namespace App\Core\Tenancy\Concerns;

use App\Core\Tenancy\Models\Tenant;
use App\Core\Tenancy\Scopes\TenantScope;
use App\Core\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use RuntimeException;

/**
 * À utiliser sur tout modèle métier : applique le scope tenant global,
 * remplit tenant_id à la création et interdit tout changement de tenant.
 */
trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope(new TenantScope);

        static::creating(function (Model $model): void {
            $context = app(TenantContext::class);

            if ($model->getAttribute('tenant_id') === null) {
                $model->setAttribute('tenant_id', $context->id());
            } elseif ($context->has() && (int) $model->getAttribute('tenant_id') !== $context->id()) {
                throw new RuntimeException(sprintf(
                    'Tentative de création de %s pour un autre tenant que le tenant courant.',
                    static::class,
                ));
            }
        });

        static::updating(function (Model $model): void {
            if ($model->isDirty('tenant_id')) {
                throw new RuntimeException(sprintf(
                    'Le tenant_id de %s est immuable.',
                    static::class,
                ));
            }
        });
    }

    /**
     * @return BelongsTo<Tenant, $this>
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
