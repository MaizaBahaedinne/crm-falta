<?php

use App\Core\SaaS\Exceptions\QuotaExceededException;
use App\Core\SaaS\Http\Middleware\EnsureFeature;
use App\Core\Security\Http\Middleware\EnsureAccountIsActive;
use App\Core\Tenancy\Http\Middleware\IdentifyTenant;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Inertia\Inertia;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        $middleware->web(append: [
            EnsureAccountIsActive::class,
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);

        $middleware->alias([
            'tenant' => IdentifyTenant::class,
            'feature' => EnsureFeature::class,
        ]);

        // L'agence doit être identifiée AVANT la résolution des modèles de
        // l'URL ({client}, {event}…) : sinon le scope tenant ne s'applique
        // pas encore et un id d'une autre agence serait résolu.
        $middleware->prependToPriorityList(SubstituteBindings::class, IdentifyTenant::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Quota du plan atteint (phase 8) : toast d'erreur dans l'interface,
        // 403 explicite pour l'API.
        $exceptions->render(function (QuotaExceededException $e, Request $request) {
            if ($request->expectsJson() && ! $request->header('X-Inertia')) {
                return response()->json(['message' => $e->getMessage(), 'quota' => $e->quota->value], 403);
            }

            Inertia::flash('toast', ['type' => 'error', 'message' => $e->getMessage()]);

            return back();
        });
    })->create();
