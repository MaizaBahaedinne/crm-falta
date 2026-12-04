<?php

declare(strict_types=1);

namespace App\Core\SaaS\Http\Controllers;

use App\Core\SaaS\Services\OnboardingService;
use App\Core\Tenancy\TenantContext;
use App\Core\Tenancy\TenantResolver;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Onboarding (phase 8) : création de l'agence pour un compte qui n'en a
 * pas, et masquage de la liste « Bien démarrer » du tableau de bord.
 */
class OnboardingController
{
    public function create(Request $request): Response|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        // Déjà membre d'une agence (même suspendue) : pas de seconde agence ici.
        if ($user->tenants()->exists()) {
            return redirect()->route('dashboard');
        }

        return Inertia::render('onboarding/CreateAgency');
    }

    public function store(Request $request, OnboardingService $onboarding): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        abort_if($user->tenants()->exists(), 403, 'Ce compte est déjà rattaché à une agence.');

        $validated = $request->validate(['name' => ['required', 'string', 'min:2', 'max:255']]);

        $tenant = $onboarding->createAgency($user, $validated['name']);
        $request->session()->put(TenantResolver::SESSION_KEY, $tenant->getKey());

        return redirect()->route('dashboard')->with('success', 'Bienvenue ! Votre agence est prête.');
    }

    public function dismissChecklist(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('settings.manage'), 403);

        $tenant = app(TenantContext::class)->tenant();
        $tenant->update(['settings' => [...($tenant->settings ?? []), 'onboarding_dismissed_at' => now()->toIso8601String()]]);

        return back();
    }
}
