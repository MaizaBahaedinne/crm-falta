<?php

declare(strict_types=1);

namespace App\Modules\AI\Services;

use App\Core\SaaS\Enums\Quota;
use App\Core\SaaS\Services\Entitlements;
use App\Modules\AI\Contracts\AIProvider;
use App\Modules\AI\Models\AiInteraction;
use App\Modules\Events\Models\EventConcept;
use Illuminate\Validation\ValidationException;

/**
 * Assistant de proposition événementielle (CDC §14). L'IA génère du
 * texte uniquement : elle ne valide aucun devis, n'envoie rien, ne
 * modifie aucune donnée (garanti par construction).
 */
class EventProposalService
{
    public function __construct(
        private readonly AIProvider $provider,
        private readonly Entitlements $entitlements,
    ) {}

    /**
     * @param  array{event_type: string, participants: int, city: string, budget?: string|null, date?: string|null, notes?: string|null}  $input
     */
    public function generate(array $input, int $userId): AiInteraction
    {
        if (! $this->provider->isConfigured()) {
            throw ValidationException::withMessages([
                'ai' => 'L\'IA n\'est pas configurée : renseignez ANTHROPIC_API_KEY sur le serveur.',
            ]);
        }

        // Quota du plan (phase 8) ; agences sans abonnement : limite par défaut.
        $limit = $this->entitlements->limit(Quota::AiRequestsPerDay);

        if ($limit !== null && $this->entitlements->usage(Quota::AiRequestsPerDay) >= $limit) {
            throw ValidationException::withMessages([
                'ai' => 'Limite quotidienne d\'utilisation de l\'IA atteinte ('.$limit.' requêtes). Passez à un plan supérieur pour en obtenir davantage.',
            ]);
        }

        $prompt = $this->buildPrompt($input);

        $interaction = AiInteraction::query()->create([
            'user_id' => $userId,
            'feature' => 'event_proposal',
            'prompt' => $prompt,
            'model' => $this->provider->model(),
            'status' => 'success',
        ]);

        try {
            $result = $this->provider->complete($this->systemPrompt(), $prompt);

            $interaction->update([
                'response' => $result['text'],
                'input_tokens' => $result['input_tokens'],
                'output_tokens' => $result['output_tokens'],
            ]);
        } catch (\Throwable $e) {
            $interaction->update([
                'status' => 'failed',
                'error' => mb_substr($e->getMessage(), 0, 1000),
            ]);

            throw ValidationException::withMessages([
                'ai' => 'La génération a échoué : '.mb_substr($e->getMessage(), 0, 200),
            ]);
        }

        return $interaction->refresh();
    }

    private function systemPrompt(): string
    {
        return <<<'TXT'
Tu es l'assistant commercial d'une agence événementielle tunisienne.
Tu rédiges des propositions professionnelles en français, structurées en
Markdown avec ces sections : Concepts recommandés, Ressources et équipe
nécessaires, Planning indicatif, Budget estimatif (TND, fourchettes),
Proposition commerciale (texte prêt à envoyer au client).
Tu proposes uniquement ; tu ne confirmes jamais de prix ferme ni
d'engagement : termine par une mention indiquant que la proposition est
indicative et sera affinée par l'équipe commerciale.
TXT;
    }

    /**
     * @param  array{event_type: string, participants: int, city: string, budget?: string|null, date?: string|null, notes?: string|null}  $input
     */
    private function buildPrompt(array $input): string
    {
        // Le catalogue réel du tenant ancre les recommandations.
        $catalog = EventConcept::query()
            ->where('is_active', true)
            ->get()
            ->map(function (EventConcept $concept): string {
                $line = "- {$concept->name}";
                if ($concept->capacity_min !== null || $concept->capacity_max !== null) {
                    $line .= ' (capacité '.($concept->capacity_min ?? '?').'-'.($concept->capacity_max ?? '?').')';
                }
                if ($concept->suggested_price !== null) {
                    $line .= ", prix conseillé {$concept->suggested_price} TND";
                }

                return $line;
            })
            ->implode("\n");

        $lines = [
            'Demande client :',
            "- Type d'événement : {$input['event_type']}",
            "- Participants : {$input['participants']}",
            "- Ville : {$input['city']}",
        ];

        if (! empty($input['budget'])) {
            $lines[] = "- Budget indicatif : {$input['budget']} TND";
        }
        if (! empty($input['date'])) {
            $lines[] = "- Date souhaitée : {$input['date']}";
        }
        if (! empty($input['notes'])) {
            $lines[] = "- Précisions : {$input['notes']}";
        }

        $lines[] = "\nCatalogue de concepts de l'agence :\n".($catalog !== '' ? $catalog : '(catalogue vide)');

        return implode("\n", $lines);
    }
}
