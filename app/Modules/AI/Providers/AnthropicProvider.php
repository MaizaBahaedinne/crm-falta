<?php

declare(strict_types=1);

namespace App\Modules\AI\Providers;

use App\Modules\AI\Contracts\AIProvider;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class AnthropicProvider implements AIProvider
{
    public function isConfigured(): bool
    {
        return (string) config('services.anthropic.key') !== '';
    }

    public function model(): string
    {
        return (string) config('services.anthropic.model', 'claude-sonnet-5-5');
    }

    public function complete(string $system, string $prompt): array
    {
        $response = Http::withHeaders([
            'x-api-key' => (string) config('services.anthropic.key'),
            'anthropic-version' => '2023-06-01',
        ])
            ->timeout(120)
            ->post('https://api.anthropic.com/v1/messages', [
                'model' => $this->model(),
                'max_tokens' => 4096,
                'system' => $system,
                'messages' => [
                    ['role' => 'user', 'content' => $prompt],
                ],
            ]);

        if ($response->failed()) {
            throw new RuntimeException('Erreur du fournisseur IA : '.$response->status().' '.mb_substr($response->body(), 0, 500));
        }

        $text = '';
        foreach ((array) $response->json('content', []) as $block) {
            if (($block['type'] ?? null) === 'text') {
                $text .= $block['text'];
            }
        }

        return [
            'text' => $text,
            'input_tokens' => $response->json('usage.input_tokens'),
            'output_tokens' => $response->json('usage.output_tokens'),
        ];
    }
}
