<?php

declare(strict_types=1);

namespace App\Core\SaaS\Http\Controllers;

use App\Core\SaaS\Models\Plan;
use App\Core\SaaS\Models\SaasInvoice;
use App\Core\SaaS\Services\Entitlements;
use App\Core\SaaS\Services\SubscriptionService;
use App\Core\SaaS\Support\SaasPresenter;
use App\Core\Tenancy\TenantContext;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/**
 * Abonnement de l'agence (vue agence) : plan, consommation des quotas,
 * changement de plan en libre-service, factures SaaS. Réservé à
 * settings.manage (propriétaire, direction, administrateur d'agence).
 */
class SubscriptionController
{
    public function show(Request $request, Entitlements $entitlements): Response
    {
        abort_unless($request->user()->can('settings.manage'), 403);

        $tenant = app(TenantContext::class)->tenant();

        return Inertia::render('subscription/Index', [
            'subscription' => SaasPresenter::subscription($entitlements->subscription($tenant)),
            'quotas' => $entitlements->quotas($tenant),
            'features' => $entitlements->features($tenant),
            'plans' => Plan::query()->where('is_active', true)->orderBy('sort_order')->orderBy('price')->get()
                ->map(fn (Plan $plan): array => SaasPresenter::plan($plan)),
            'invoices' => SaasInvoice::query()->where('tenant_id', $tenant->id)->latest('issued_at')->latest('id')->limit(24)->get()
                ->map(fn (SaasInvoice $invoice): array => SaasPresenter::invoice($invoice)),
            'catalog' => SaasPresenter::catalog(),
            'paymentInfo' => [
                'seller' => config('saas.seller.name'),
                'bank' => config('saas.seller.bank'),
                'email' => config('saas.seller.email'),
            ],
        ]);
    }

    public function changePlan(Request $request, SubscriptionService $subscriptions): RedirectResponse
    {
        abort_unless($request->user()->can('settings.manage'), 403);

        $request->validate([
            'plan_id' => ['required', 'integer', Rule::exists('plans', 'id')->where('is_active', true)],
        ]);

        $plan = Plan::query()->findOrFail($request->integer('plan_id'));
        $subscriptions->changePlan(app(TenantContext::class)->tenant(), $plan);

        return back()->with('success', "Votre agence est maintenant sur le plan {$plan->name}.");
    }

    public function invoicePdf(Request $request, SaasInvoice $invoice): HttpResponse
    {
        abort_unless($request->user()->can('settings.manage'), 403);
        // Donnée plateforme sans scope automatique : vérification explicite.
        abort_unless($invoice->tenant_id === app(TenantContext::class)->id(), 404);

        return self::pdf($invoice);
    }

    public static function pdf(SaasInvoice $invoice): HttpResponse
    {
        return Pdf::loadView('pdf.saas-invoice', [
            'invoice' => $invoice->loadMissing('tenant'),
            'seller' => config('saas.seller'),
        ])->download("{$invoice->number}.pdf");
    }
}
