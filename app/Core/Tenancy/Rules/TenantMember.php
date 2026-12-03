<?php

declare(strict_types=1);

namespace App\Core\Tenancy\Rules;

use App\Core\Tenancy\TenantContext;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

/**
 * Valide qu'un user_id correspond à un membre du tenant courant
 * (les utilisateurs sont globaux : SameTenant ne s'applique pas à eux).
 */
class TenantMember implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $context = app(TenantContext::class);

        if (! $context->has()) {
            $fail('Aucun tenant courant pour valider :attribute.');

            return;
        }

        $isMember = DB::table('tenant_user')
            ->where('tenant_id', $context->id())
            ->where('user_id', $value)
            ->exists();

        if (! $isMember) {
            $fail('Cet utilisateur n\'appartient pas à votre agence.');
        }
    }
}
