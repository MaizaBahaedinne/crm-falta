<?php

declare(strict_types=1);

namespace App\Modules\Automation\Http\Controllers;

use App\Modules\Automation\Models\AutomationRule;
use App\Modules\Automation\Models\AutomationRun;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AutomationRulesController
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('settings.manage'), 403);

        return Inertia::render('automation/Index', [
            'rules' => AutomationRule::query()
                ->withCount('runs')
                ->orderBy('name')
                ->get()
                ->map(fn (AutomationRule $rule) => [
                    'id' => $rule->id,
                    'name' => $rule->name,
                    'trigger' => $rule->trigger,
                    'action' => $rule->action,
                    'delay_minutes' => $rule->delay_minutes,
                    'is_active' => $rule->is_active,
                    'runs_count' => $rule->runs_count,
                ]),
            'runs' => AutomationRun::query()
                ->with('rule:id,name')
                ->latest()
                ->limit(30)
                ->get()
                ->map(fn ($run) => [
                    'id' => $run->id,
                    'rule' => $run->rule?->name,
                    'trigger' => $run->trigger,
                    'status' => $run->status,
                    'output' => $run->output,
                    'error' => $run->error,
                    'date' => $run->created_at?->format('d/m/Y H:i'),
                ]),
            'triggers' => AutomationRule::TRIGGERS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('settings.manage'), 403);

        $validated = $this->validated($request);

        AutomationRule::query()->create($validated);

        return back()->with('success', 'Règle créée.');
    }

    public function update(Request $request, AutomationRule $rule): RedirectResponse
    {
        abort_unless($request->user()->can('settings.manage'), 403);

        // Basculer actif/inactif uniquement
        if ($request->has('is_active') && count($request->all()) === 1) {
            $rule->update(['is_active' => $request->boolean('is_active')]);

            return back();
        }

        $rule->update($this->validated($request));

        return back()->with('success', 'Règle mise à jour.');
    }

    public function destroy(Request $request, AutomationRule $rule): RedirectResponse
    {
        abort_unless($request->user()->can('settings.manage'), 403);

        $rule->delete();

        return back()->with('success', 'Règle supprimée.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'trigger' => ['required', Rule::in(AutomationRule::TRIGGERS)],
            'delay_minutes' => ['nullable', 'integer', 'min:0', 'max:10080'],
            'action.type' => ['required', Rule::in(AutomationRule::ACTIONS)],
            'action.params' => ['required', 'array'],
            'action.params.to' => ['required_if:action.type,email', Rule::in(['client', 'owner', 'custom'])],
            'action.params.custom_email' => ['required_if:action.params.to,custom', 'nullable', 'email'],
            'action.params.subject' => ['required_if:action.type,email', 'nullable', 'string', 'max:255'],
            'action.params.body' => ['required_if:action.type,email', 'nullable', 'string', 'max:10000'],
            'action.params.title' => ['required_if:action.type,task', 'nullable', 'string', 'max:255'],
            'action.params.due_in_days' => ['nullable', 'integer', 'min:0', 'max:365'],
            'action.params.message' => ['required_if:action.type,notify', 'nullable', 'string', 'max:1000'],
        ]);

        $validated['delay_minutes'] ??= 0;

        return $validated;
    }
}
