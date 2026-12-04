<?php

declare(strict_types=1);

namespace App\Modules\AI\Contracts;

/**
 * Service IA indépendant du fournisseur (CDC §14).
 */
interface AIProvider
{
    public function isConfigured(): bool;

    public function model(): string;

    /**
     * @return array{text: string, input_tokens: int|null, output_tokens: int|null}
     */
    public function complete(string $system, string $prompt): array;
}
