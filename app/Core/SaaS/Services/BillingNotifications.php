<?php

declare(strict_types=1);

namespace App\Core\SaaS\Services;

use App\Core\Notifications\InAppNotification;
use App\Core\Notifications\NotificationCategory;
use App\Core\Notifications\Notifier;
use App\Core\Tenancy\Models\Tenant;

/** Notifications d'abonnement destinées aux propriétaires de l'agence. */
class BillingNotifications
{
    public function __construct(private readonly Notifier $notifier) {}

    public function toOwners(?Tenant $tenant, string $title, ?string $body = null, string $level = 'info'): void
    {
        if ($tenant === null) {
            return;
        }

        $this->notifier->send($this->notifier->owners($tenant), new InAppNotification(
            NotificationCategory::Billing, $title, $body, '/subscription', $level, $tenant->id,
        ));
    }
}
