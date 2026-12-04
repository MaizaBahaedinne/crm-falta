<?php

declare(strict_types=1);

namespace App\Modules\Automation\Notifications;

use App\Core\Notifications\InAppNotification;
use App\Core\Notifications\NotificationCategory;

/**
 * Action « notifier » d'une règle d'automatisation : notification interne
 * (cloche) + Web Push si configuré, selon les préférences de l'utilisateur.
 */
class AutomationNotification extends InAppNotification
{
    public function __construct(
        public readonly string $message,
        ?string $url = null,
    ) {
        parent::__construct(NotificationCategory::Automation, $message, null, $url);
    }
}
