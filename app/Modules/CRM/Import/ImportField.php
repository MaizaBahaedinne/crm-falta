<?php

declare(strict_types=1);

namespace App\Modules\CRM\Import;

use Illuminate\Support\Str;

/**
 * Champ cible d'un import : libellé, caractère obligatoire et en-têtes
 * reconnus automatiquement (comparaison sans accents ni ponctuation).
 */
final class ImportField
{
    /**
     * @param  list<string>  $synonyms
     */
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly bool $required = false,
        public readonly array $synonyms = [],
        public readonly ?string $hint = null,
        public readonly ?string $group = null,
    ) {}

    public function matches(string $header): bool
    {
        $normalized = self::normalizeHeader($header);

        foreach ([$this->key, $this->label, ...$this->synonyms] as $candidate) {
            if (self::normalizeHeader($candidate) === $normalized) {
                return true;
            }
        }

        return false;
    }

    public static function normalizeHeader(string $value): string
    {
        $ascii = Str::lower(Str::ascii($value));

        return trim((string) preg_replace('/[^a-z0-9]+/', ' ', $ascii));
    }

    /**
     * @return array{key: string, label: string, required: bool, hint: string|null, group: string|null}
     */
    public function toArray(): array
    {
        return [
            'key' => $this->key,
            'label' => $this->label,
            'required' => $this->required,
            'hint' => $this->hint,
            'group' => $this->group,
        ];
    }
}
