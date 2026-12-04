<?php

declare(strict_types=1);

namespace App\Modules\Automation\Notifications;

use App\Models\User;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

class AutomationNotification extends Notification
{
    public function __construct(
        public readonly string $message,
        public readonly ?string $url = null,
    ) {}

    /**
     * Base de données toujours ; Web Push (PWA, CDC §15) seulement si les
     * clés VAPID sont configurées et que l'utilisateur a abonné un appareil.
     *
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        $channels = ['database'];

        // Les deux clés sont requises : une configuration partielle ferait
        // échouer l'envoi après l'écriture en base (doublons à la reprise).
        if (filled(config('webpush.vapid.public_key'))
            && filled(config('webpush.vapid.private_key'))
            && $notifiable instanceof User
            && $notifiable->pushSubscriptions()->exists()) {
            $channels[] = WebPushChannel::class;
        }

        return $channels;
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

    public function toWebPush(object $notifiable, Notification $notification): WebPushMessage
    {
        return (new WebPushMessage)
            ->title((string) config('app.name'))
            ->body($this->message)
            ->icon('/icons/icon-192.png')
            ->badge('/icons/icon-192.png')
            ->data(['url' => $this->url ?? '/dashboard'])
            ->options(['TTL' => 86400]);
    }
}
