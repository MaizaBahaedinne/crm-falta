<?php

declare(strict_types=1);

namespace App\Core\SaaS\Http\Controllers;

use App\Core\SaaS\Http\Requests\StoreTenantRequest;
use App\Core\SaaS\Http\Requests\UpdateTenantStatusRequest;
use App\Core\Tenancy\Models\Tenant;
use App\Core\Tenancy\TenantService;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class SaasTenantsController
{
    public function index(): Response
    {
        return Inertia::render('saas/Tenants', [
            'tenants' => Tenant::query()
                ->withCount('users')
                ->latest()
                ->paginate(25)
                ->through(fn (Tenant $tenant) => [
                    'id' => $tenant->id,
                    'name' => $tenant->name,
                    'slug' => $tenant->slug,
                    'status' => $tenant->status,
                    'users_count' => $tenant->users_count,
                    'created_at' => $tenant->created_at?->toDateString(),
                ]),
        ]);
    }

    public function store(StoreTenantRequest $request, TenantService $service): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($validated, $service): void {
            $owner = User::query()->firstOrCreate(
                ['email' => $validated['owner_email']],
                [
                    'name' => $validated['owner_name'],
                    // Mot de passe temporaire aléatoire : le propriétaire
                    // passera par la réinitialisation de mot de passe.
                    'password' => Str::password(32),
                ],
            );

            $service->createTenant($validated['name'], $owner);
        });

        return back()->with('success', 'Agence créée.');
    }

    public function updateStatus(UpdateTenantStatusRequest $request, Tenant $tenant): RedirectResponse
    {
        $tenant->update(['status' => $request->validated('status')]);

        return back()->with('success', 'Statut mis à jour.');
    }
}
