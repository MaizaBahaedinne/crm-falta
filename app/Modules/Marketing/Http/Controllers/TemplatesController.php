<?php

declare(strict_types=1);

namespace App\Modules\Marketing\Http\Controllers;

use App\Modules\Marketing\Models\EmailTemplate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TemplatesController
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('marketing.manage'), 403);

        return Inertia::render('marketing/templates/Index', [
            'templates' => EmailTemplate::query()->orderBy('name')
                ->get(['id', 'name', 'subject', 'body']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('marketing.manage'), 403);

        EmailTemplate::query()->create($this->validated($request));

        return back()->with('success', 'Modèle créé.');
    }

    public function update(Request $request, EmailTemplate $template): RedirectResponse
    {
        abort_unless($request->user()->can('marketing.manage'), 403);

        $template->update($this->validated($request));

        return back()->with('success', 'Modèle mis à jour.');
    }

    public function destroy(Request $request, EmailTemplate $template): RedirectResponse
    {
        abort_unless($request->user()->can('marketing.manage'), 403);

        $template->delete();

        return back()->with('success', 'Modèle supprimé.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'subject' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:100000'],
        ]);
    }
}
