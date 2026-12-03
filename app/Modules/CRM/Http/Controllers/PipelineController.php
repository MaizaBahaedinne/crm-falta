<?php

declare(strict_types=1);

namespace App\Modules\CRM\Http\Controllers;

use App\Modules\CRM\Actions\MoveOpportunityStageAction;
use App\Modules\CRM\Http\Requests\StoreOpportunityRequest;
use App\Modules\CRM\Models\Client;
use App\Modules\CRM\Models\Opportunity;
use App\Modules\CRM\Models\Pipeline;
use App\Modules\CRM\Models\PipelineStage;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PipelineController
{
    use AuthorizesRequests;

    /**
     * Vue Kanban du pipeline par défaut.
     */
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Opportunity::class);

        $pipeline = Pipeline::default();
        abort_if($pipeline === null, 404, 'Aucun pipeline configuré.');

        $stages = $pipeline->stages()->get()->map(fn (PipelineStage $stage) => [
            'id' => $stage->id,
            'name' => $stage->name,
            'is_won' => $stage->is_won,
            'is_lost' => $stage->is_lost,
            'opportunities' => $stage->opportunities()
                ->with(['client:id,name', 'owner:id,name'])
                ->orderBy('position')
                ->orderByDesc('id')
                ->get()
                ->map(fn (Opportunity $o) => [
                    'id' => $o->id,
                    'title' => $o->title,
                    'amount' => $o->amount,
                    'currency' => $o->currency,
                    'client' => $o->client?->name,
                    'owner' => $o->owner?->name,
                    'expected_close_date' => $o->expected_close_date?->format('d/m/Y'),
                ]),
        ]);

        return Inertia::render('crm/pipeline/Index', [
            'pipeline' => ['id' => $pipeline->id, 'name' => $pipeline->name],
            'stages' => $stages,
            'clients' => Client::query()->orderBy('name')->get(['id', 'name']),
            'can' => [
                'create' => $request->user()->can('create', Opportunity::class),
                'move' => $request->user()->can('opportunities.move'),
                'delete' => $request->user()->can('opportunities.delete'),
            ],
        ]);
    }

    public function store(StoreOpportunityRequest $request): RedirectResponse
    {
        $stage = PipelineStage::query()->findOrFail((int) $request->validated('stage_id'));

        Opportunity::query()->create([
            ...$request->validated(),
            'pipeline_id' => $stage->pipeline_id,
        ]);

        return back()->with('success', 'Opportunité créée.');
    }

    public function update(StoreOpportunityRequest $request, Opportunity $opportunity): RedirectResponse
    {
        $opportunity->update($request->safe()->except(['stage_id']));

        return back()->with('success', 'Opportunité mise à jour.');
    }

    public function move(Request $request, Opportunity $opportunity, MoveOpportunityStageAction $action): RedirectResponse
    {
        $this->authorize('move', $opportunity);

        $validated = $request->validate([
            'stage_id' => ['required', 'integer'],
            'position' => ['nullable', 'integer', 'min:0'],
        ]);

        // Scope tenant : une étape d'un autre tenant est introuvable → 404.
        $stage = PipelineStage::query()->findOrFail((int) $validated['stage_id']);

        $action->execute($opportunity, $stage, (int) ($validated['position'] ?? 0));

        return back();
    }

    public function destroy(Request $request, Opportunity $opportunity): RedirectResponse
    {
        $this->authorize('delete', $opportunity);

        $opportunity->delete();

        return back()->with('success', 'Opportunité supprimée.');
    }
}
