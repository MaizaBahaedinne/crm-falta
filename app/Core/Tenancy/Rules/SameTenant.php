<?php

declare(strict_types=1);

namespace App\Core\Tenancy\Rules;

use App\Core\Tenancy\TenantContext;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Model;

/**
 * Valide qu'une clé étrangère référence une entité du tenant courant.
 *
 * Usage : 'client_id' => ['required', new SameTenant(Client::class)]
 */
class SameTenant implements ValidationRule
{
    /**
     * @param  class-string<Model>  $modelClass
     */
    public function __construct(
        private readonly string $modelClass,
        private readonly string $column = 'id',
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $context = app(TenantContext::class);

        if (! $context->has()) {
            $fail('Aucun tenant courant pour valider :attribute.');

            return;
        }

        // Le scope global BelongsToTenant filtre déjà par tenant courant :
        // si la ligne n'est pas visible, elle appartient à un autre tenant.
        $exists = $this->modelClass::query()
            ->where($this->column, $value)
            ->exists();

        if (! $exists) {
            $fail('La valeur de :attribute n\'appartient pas à votre agence.');
        }
    }
}
