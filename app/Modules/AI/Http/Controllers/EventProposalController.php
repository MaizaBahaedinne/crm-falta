<?php

declare(strict_types=1);

namespace App\Modules\AI\Http\Controllers;

use App\Core\SaaS\Enums\Quota;
use App\Core\SaaS\Services\Entitlements;
use App\Modules\AI\Contracts\AIProvider;
use App\Modules\AI\Models\AiInteraction;
use App\Modules\AI\Services\EventProposalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class EventProposalController
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('opportunities.create'), 403);

        return Inertia::render('ai/Proposal', [
            'history' => AiInteraction::query()
                ->where('feature', 'event_proposal')
                ->where('status', 'success')
                ->latest()
                ->limit(10)
                ->get()
                ->map(fn (AiInteraction $i) => [
                    'id' => $i->id,
                    'response' => $i->response,
                    'date' => $i->created_at?->format('d/m/Y H:i'),
                ]),
            'configured' => app(AIProvider::class)->isConfigured(),
            'dailyLimit' => app(Entitlements::class)->limit(Quota::AiRequestsPerDay),
        ]);
    }

    public function generate(Request $request, EventProposalService $service): RedirectResponse
    {
        abort_unless($request->user()->can('opportunities.create'), 403);

        $validated = $request->validate([
            'event_type' => ['required', 'string', 'max:255'],
            'participants' => ['required', 'integer', 'min:1', 'max:100000'],
            'city' => ['required', 'string', 'max:100'],
            'budget' => ['nullable', 'string', 'max:50'],
            'date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $service->generate([
            'event_type' => $validated['event_type'],
            'participants' => (int) $validated['participants'],
            'city' => $validated['city'],
            'budget' => $validated['budget'] ?? null,
            'date' => $validated['date'] ?? null,
            'notes' => $validated['notes'] ?? null,
        ], $request->user()->id);

        return back()->with('success', 'Proposition générée.');
    }
}
