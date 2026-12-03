<?php

declare(strict_types=1);

namespace App\Modules\CRM\Policies;

use App\Models\User;
use App\Modules\CRM\Models\Lead;

class LeadPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('leads.view');
    }

    public function view(User $user, Lead $lead): bool
    {
        return $user->can('leads.view');
    }

    public function create(User $user): bool
    {
        return $user->can('leads.create');
    }

    public function update(User $user, Lead $lead): bool
    {
        return $user->can('leads.update');
    }

    public function delete(User $user, Lead $lead): bool
    {
        return $user->can('leads.delete');
    }

    public function convert(User $user, Lead $lead): bool
    {
        return $user->can('leads.convert') && ! $lead->isConverted();
    }
}
