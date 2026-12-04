<?php

declare(strict_types=1);

namespace App\Core\Security\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Un compte suspendu par le Super Admin est déconnecté à sa requête suivante,
 * quel que soit le moyen de connexion (mot de passe, passkey, « se souvenir de moi »).
 */
class EnsureAccountIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User && $user->isSuspended()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson() && ! $request->header('X-Inertia')) {
                abort(403, 'Ce compte est suspendu.');
            }

            return redirect()->route('login')->withErrors(['email' => 'Ce compte est suspendu. Contactez le support.']);
        }

        return $next($request);
    }
}
