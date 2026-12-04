<?php

declare(strict_types=1);

namespace App\Modules\Marketing\Http\Controllers;

use App\Modules\Marketing\Models\EmailSubscriber;
use Illuminate\Contracts\View\View;

/**
 * Désinscription publique (lien dans chaque email, CDC §11.1).
 * Hors authentification et hors middleware tenant : le couple
 * id + token (48 caractères aléatoires) identifie l'abonné.
 */
class UnsubscribeController
{
    public function __invoke(int $subscriber, string $token): View
    {
        $record = EmailSubscriber::query()
            ->whereKey($subscriber)
            ->where('token', $token)
            ->first();

        if ($record === null) {
            abort(404);
        }

        if ($record->unsubscribed_at === null) {
            $record->forceFill(['unsubscribed_at' => now()])->save();
        }

        return view('marketing.unsubscribed');
    }
}
