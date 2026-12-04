<?php

declare(strict_types=1);

namespace App\Core\SaaS\Http\Middleware;

use App\Core\SaaS\Enums\Feature;
use App\Core\SaaS\Services\Entitlements;
use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Bloque l'accès à un module non inclus dans le plan de l'agence
 * (usage : ->middleware('feature:marketing'), après le middleware tenant).
 */
class EnsureFeature
{
    public function __construct(private readonly Entitlements $entitlements) {}

    public function handle(Request $request, Closure $next, string $feature): Response
    {
        $module = Feature::from($feature);

        if ($this->entitlements->hasFeature($module)) {
            return $next($request);
        }

        $message = "Le module « {$module->label()} » n'est pas inclus dans le plan de votre agence.";

        if ($request->expectsJson() && ! $request->header('X-Inertia')) {
            abort(403, $message);
        }

        Inertia::flash('toast', ['type' => 'warning', 'message' => $message]);

        return redirect()->route('dashboard');
    }
}
