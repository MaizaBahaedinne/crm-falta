<?php

declare(strict_types=1);

namespace App\Modules\Automation\Notifications;

use Illuminate\Notifications\Notification;

class AutomationNotification extends Notification
{
    public function __construct(
        public readonly string $message,
        public readonly ?string $url = null,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, string|null>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'message' => $this->message,
            'url' => $this->url,
        ];
    }
}
