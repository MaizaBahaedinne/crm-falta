<?php

declare(strict_types=1);

use App\Core\Tenancy\TenantResolver;
use App\Modules\AI\Contracts\AIProvider;
use App\Modules\AI\Models\AiInteraction;
use App\Modules\AI\Services\EventProposalService;

/**
 * Fournisseur factice : jamais d'appel réseau en test (CDC §25 — ne pas
 * prétendre qu'une intégration fonctionne sans identifiants réels).
 */
class FakeAIProvider implements AIProvider
{
    public bool $configured = true;

    public function isConfigured(): bool
    {
        return $this->configured;
    }

    public function model(): string
    {
        return 'fake-model';
    }

    public function complete(string $system, string $prompt): array
    {
        return [
            'text' => "## Concepts recommandés\n- Olympiades\n\n(prompt reçu : ".mb_substr($prompt, 0, 50).'…)',
            'input_tokens' => 100,
            'output_tokens' => 200,
        ];
    }
}

beforeEach(function () {
    $this->fakeAI = new FakeAIProvider;
    app()->instance(AIProvider::class, $this->fakeAI);
});

it('génère une proposition ancrée sur le catalogue et la journalise', function () {
    actingAsTenantOwner();

    $this->post('/ai/proposal', [
        'event_type' => 'Team Building',
        'participants' => 150,
        'city' => 'Sousse',
        'budget' => '30000',
    ])->assertRedirect()->assertSessionDoesntHaveErrors();

    $interaction = AiInteraction::query()->firstOrFail();
    expect($interaction->feature)->toBe('event_proposal')
        ->and($interaction->status)->toBe('success')
        ->and($interaction->prompt)->toContain('Sousse')
        ->and($interaction->prompt)->toContain('Olympiades') // catalogue du tenant injecté
        ->and($interaction->response)->toContain('Concepts recommandés')
        ->and($interaction->model)->toBe('fake-model')
        ->and($interaction->input_tokens)->toBe(100);
});

it('refuse clairement quand l\'IA n\'est pas configurée', function () {
    actingAsTenantOwner();
    $this->fakeAI->configured = false;

    $this->post('/ai/proposal', [
        'event_type' => 'Séminaire', 'participants' => 50, 'city' => 'Tunis',
    ])->assertSessionHasErrors('ai');

    expect(AiInteraction::query()->count())->toBe(0);
});

it('applique la limite quotidienne par tenant', function () {
    actingAsTenantOwner();

    for ($i = 0; $i < EventProposalService::DAILY_LIMIT; $i++) {
        AiInteraction::query()->create(['feature' => 'event_proposal', 'prompt' => 'x', 'status' => 'success']);
    }

    $this->post('/ai/proposal', [
        'event_type' => 'Team Building', 'participants' => 10, 'city' => 'Tunis',
    ])->assertSessionHasErrors('ai');
});

it('exige opportunities.create et isole l\'historique par tenant', function () {
    [, $tenant] = actingAsTenantOwner();
    AiInteraction::query()->create(['feature' => 'event_proposal', 'prompt' => 'secret A', 'response' => 'rep A', 'status' => 'success']);

    // Animateur : pas d'accès
    $animateur = tenantMemberWithRole($tenant, 'Animateur');
    $this->actingAs($animateur);
    session()->forget(TenantResolver::SESSION_KEY);
    $this->get('/ai/proposal')->assertForbidden();

    // Tenant B ne voit pas l'historique de A
    actingAsTenantOwner();
    session()->forget(TenantResolver::SESSION_KEY);
    $this->get('/ai/proposal')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->has('history', 0));
});
