<?php

declare(strict_types=1);

namespace App\Core\Notifications;

use App\Core\Notifications\Channels\TenantDatabaseChannel;
use App\Core\Tenancy\TenantContext;
use App\Models\User;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

/**
 * Notification interne : cloche de l'en-tête + page Notifications, et
 * Web Push (PWA) si configuré. Respecte les préférences de l'utilisateur.
 */
class InAppNotification extends Notification
{
    public const LEVELS = ['info', 'success', 'warning', 'danger'];

    public readonly ?int $tenantId;

    public function __construct(
        public readonly NotificationCategory $category,
        public readonly string $title,
        public readonly ?string $body = null,
        public readonly ?string $url = null,
        public readonly string $level = 'info',
        ?int $tenantId = null,
        public readonly ?string $actor = null,
    ) {
        // Par défaut : l'agence courante (null hors contexte agence = plateforme).
        $this->tenantId = $tenantId ?? (app(TenantContext::class)->has() ? app(TenantContext::class)->id() : null);
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        $channels = [];

        if (! $notifiable instanceof User) {
            return [TenantDatabaseChannel::class];
        }

        if (NotificationPreferences::for($notifiable)->wants($this->category, 'in_app')) {
            $channels[] = TenantDatabaseChannel::class;
        }

        // Les deux clés VAPID sont requises, et un appareil abonné.
        if (filled(config('webpush.vapid.public_key'))
            && filled(config('webpush.vapid.private_key'))
            && NotificationPreferences::for($notifiable)->wants($this->category, 'push')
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
            'category' => $this->category->value,
            'title' => $this->title,
            'body' => $this->body,
            'url' => $this->url,
            'level' => in_array($this->level, self::LEVELS, true) ? $this->level : 'info',
            'actor' => $this->actor,
        ];
    }

    public function toWebPush(object $notifiable, Notification $notification): WebPushMessage
    {
        return (new WebPushMessage)
            ->title($this->title)
            ->body($this->body ?? (string) config('app.name'))
            ->icon('/icons/icon-192.png')
            ->badge('/icons/icon-192.png')
            ->data(['url' => $this->url ?? '/notifications'])
            ->options(['TTL' => 86400]);
    }
}
