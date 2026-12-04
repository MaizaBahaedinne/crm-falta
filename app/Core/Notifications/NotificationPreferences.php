<?php

declare(strict_types=1);

namespace App\Core\Notifications;

use App\Models\User;

/**
 * Préférences de notification d'un utilisateur, par catégorie et par canal
 * (in_app = cloche, push = Web Push). Tout est activé par défaut.
 */
final class NotificationPreferences
{
    public const CHANNELS = ['in_app', 'push'];

    /** @param array<string, array<string, bool>> $values */
    private function __construct(private readonly array $values) {}

    public static function for(User $user): self
    {
        $raw = $user->notification_preferences;

        return new self(is_array($raw) ? $raw : []);
    }

    public function wants(NotificationCategory $category, string $channel): bool
    {
        return (bool) ($this->values[$category->value][$channel] ?? true);
    }

    /**
     * Matrice complète pour l'écran de préférences.
     *
     * @return array<string, array<string, bool>>
     */
    public function matrix(): array
    {
        $matrix = [];

        foreach (NotificationCategory::cases() as $category) {
            foreach (self::CHANNELS as $channel) {
                $matrix[$category->value][$channel] = $this->wants($category, $channel);
            }
        }

        return $matrix;
    }
}
