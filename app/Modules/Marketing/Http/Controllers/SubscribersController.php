<?php

declare(strict_types=1);

namespace App\Modules\Marketing\Http\Controllers;

use App\Modules\Marketing\Models\EmailSubscriber;
use App\Modules\Marketing\Services\SubscriberSyncService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SubscribersController
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('marketing.manage'), 403);

        $subscribers = EmailSubscriber::query()
            ->when($request->string('q')->isNotEmpty(), function ($query) use ($request): void {
                $q = $request->string('q')->toString();
                $query->where(fn ($sub) => $sub
                    ->where('email', 'like', "%{$q}%")
                    ->orWhere('name', 'like', "%{$q}%"));
            })
            ->latest()
            ->paginate(25)
            ->withQueryString()
            ->through(fn (EmailSubscriber $s) => [
                'id' => $s->id,
                'email' => $s->email,
                'name' => $s->name,
                'subscribed' => $s->isSubscribed(),
                'source' => $s->client_id ? 'Client' : ($s->lead_id ? 'Prospect' : 'Manuel'),
            ]);

        return Inertia::render('marketing/subscribers/Index', [
            'subscribers' => $subscribers,
            'filters' => $request->only(['q']),
            'stats' => [
                'total' => EmailSubscriber::query()->count(),
                'active' => EmailSubscriber::query()->whereNull('unsubscribed_at')->count(),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('marketing.manage'), 403);

        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'name' => ['nullable', 'string', 'max:255'],
        ]);

        $exists = EmailSubscriber::query()
            ->where('email', mb_strtolower($validated['email']))
            ->exists();

        if ($exists) {
            return back()->withErrors(['email' => 'Cet email est déjà dans l\'audience.']);
        }

        EmailSubscriber::query()->create([
            'email' => mb_strtolower($validated['email']),
            'name' => $validated['name'] ?? null,
        ]);

        return back()->with('success', 'Abonné ajouté.');
    }

    public function sync(Request $request, SubscriberSyncService $service): RedirectResponse
    {
        abort_unless($request->user()->can('marketing.manage'), 403);

        $result = $service->syncFromCrm();

        return back()->with('success', "{$result['created']} abonné(s) ajouté(s) depuis le CRM.");
    }

    public function unsubscribe(Request $request, EmailSubscriber $subscriber): RedirectResponse
    {
        abort_unless($request->user()->can('marketing.manage'), 403);

        $subscriber->forceFill(['unsubscribed_at' => now()])->save();

        return back()->with('success', 'Abonné désinscrit.');
    }
}
