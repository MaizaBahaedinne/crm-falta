<?php

declare(strict_types=1);

namespace App\Modules\Marketing\Http\Controllers;

use App\Core\Tenancy\Rules\SameTenant;
use App\Modules\Marketing\Enums\CampaignStatus;
use App\Modules\Marketing\Models\Campaign;
use App\Modules\Marketing\Models\CampaignRecipient;
use App\Modules\Marketing\Models\EmailTemplate;
use App\Modules\Marketing\Services\CampaignService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class CampaignsController
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('marketing.manage'), 403);

        $campaigns = Campaign::query()
            ->latest()
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Campaign $c) => [
                'id' => $c->id,
                'name' => $c->name,
                'subject' => $c->subject,
                'status' => $c->status->value,
                'status_label' => $c->status->label(),
                'scheduled_at' => $c->scheduled_at?->format('d/m/Y H:i'),
                'sent_at' => $c->sent_at?->format('d/m/Y H:i'),
                'total_count' => $c->total_count,
                'sent_count' => $c->sent_count,
                'failed_count' => $c->failed_count,
            ]);

        return Inertia::render('marketing/campaigns/Index', [
            'campaigns' => $campaigns,
            'templates' => EmailTemplate::query()->orderBy('name')->get(['id', 'name', 'subject', 'body']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('marketing.manage'), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'subject' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:100000'],
            'template_id' => ['nullable', 'integer',
                new SameTenant(EmailTemplate::class)],
            'scheduled_at' => ['nullable', 'date', 'after:now'],
        ]);

        $campaign = Campaign::query()->create($validated);

        if ($campaign->scheduled_at !== null) {
            $campaign->forceFill(['status' => CampaignStatus::Scheduled])->save();
        }

        return redirect()->route('marketing.campaigns.show', $campaign)
            ->with('success', 'Campagne créée.');
    }

    public function show(Request $request, Campaign $campaign): Response
    {
        abort_unless($request->user()->can('marketing.manage'), 403);

        return Inertia::render('marketing/campaigns/Show', [
            'campaign' => [
                'id' => $campaign->id,
                'name' => $campaign->name,
                'subject' => $campaign->subject,
                'body' => $campaign->body,
                'status' => $campaign->status->value,
                'status_label' => $campaign->status->label(),
                'scheduled_at' => $campaign->scheduled_at?->format('d/m/Y H:i'),
                'sent_at' => $campaign->sent_at?->format('d/m/Y H:i'),
                'total_count' => $campaign->total_count,
                'sent_count' => $campaign->sent_count,
                'failed_count' => $campaign->failed_count,
                'skipped_count' => $campaign->recipients()
                    ->where('status', CampaignRecipient::STATUS_SKIPPED)->count(),
            ],
            'can' => [
                'send' => $campaign->status->isEditable(),
            ],
        ]);
    }

    public function send(Request $request, Campaign $campaign, CampaignService $service): RedirectResponse
    {
        abort_unless($request->user()->can('marketing.manage'), 403);

        $service->send($campaign);

        return back()->with('success', 'Envoi lancé en arrière-plan.');
    }

    public function cancel(Request $request, Campaign $campaign): RedirectResponse
    {
        abort_unless($request->user()->can('marketing.manage'), 403);

        if (! $campaign->status->isEditable()) {
            throw ValidationException::withMessages([
                'status' => 'Cette campagne ne peut plus être annulée.',
            ]);
        }

        $campaign->forceFill(['status' => CampaignStatus::Cancelled])->save();

        return back()->with('success', 'Campagne annulée.');
    }
}
