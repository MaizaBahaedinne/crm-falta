<?php

declare(strict_types=1);

namespace App\Core\SaaS\Http\Controllers;

use App\Core\SaaS\Enums\Feature;
use App\Core\SaaS\Enums\Quota;
use App\Core\SaaS\Enums\SubscriptionStatus;
use App\Core\SaaS\Models\Plan;
use App\Core\SaaS\Support\SaasPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Plans commerciaux (Super Admin) : prix, modules inclus, quotas, essai.
 * Une modification de prix ne touche pas les abonnements en cours (prix figé).
 */
class SaasPlansController
{
    public function index(): Response
    {
        return Inertia::render('saas/Plans', [
            'plans' => Plan::query()
                ->withCount(['subscriptions as active_subscriptions_count' => fn ($q) => $q->whereIn('status', SubscriptionStatus::currentValues())])
                ->orderBy('sort_order')->orderBy('price')->get()
                ->map(fn (Plan $plan): array => [
                    ...SaasPresenter::plan($plan),
                    'active_subscriptions_count' => $plan->getAttribute('active_subscriptions_count'),
                ]),
            'catalog' => SaasPresenter::catalog(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Plan::query()->create($this->validated($request));

        return back()->with('success', 'Plan créé.');
    }

    public function update(Request $request, Plan $plan): RedirectResponse
    {
        $plan->update($this->validated($request, $plan));

        return back()->with('success', 'Plan mis à jour.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Plan $plan = null): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:100'],
            'slug' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('plans', 'slug')->ignore($plan?->id)],
            'description' => ['nullable', 'string', 'max:255'],
            'price' => ['required', 'numeric', 'min:0', 'max:999999'],
            'trial_days' => ['required', 'integer', 'min:0', 'max:365'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'is_active' => ['boolean'],
            'features' => ['array'],
            'features.*' => [Rule::in(Feature::values())],
            'limits' => ['array'],
        ];

        foreach (Quota::values() as $quota) {
            $rules["limits.{$quota}"] = ['nullable', 'integer', 'min:0', 'max:1000000'];
        }

        $validated = $request->validate($rules);

        return [
            'name' => $validated['name'],
            'slug' => $validated['slug'],
            'description' => $validated['description'] ?? null,
            'price' => number_format((float) $validated['price'], 3, '.', ''),
            'currency' => 'TND',
            'trial_days' => (int) $validated['trial_days'],
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_active' => (bool) ($validated['is_active'] ?? true),
            'features' => array_values(array_unique($validated['features'] ?? [])),
            'limits' => collect(Quota::values())
                ->mapWithKeys(fn (string $q): array => [$q => isset($validated['limits'][$q]) ? (int) $validated['limits'][$q] : null])
                ->all(),
        ];
    }
}
