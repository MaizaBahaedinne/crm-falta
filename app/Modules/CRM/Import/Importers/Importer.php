<?php

declare(strict_types=1);

namespace App\Modules\CRM\Import\Importers;

use App\Core\Tenancy\TenantContext;
use App\Modules\CRM\Import\ImportField;
use App\Modules\CRM\Import\RowError;
use App\Modules\CRM\Import\Values;
use App\Modules\CRM\Models\LeadSource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Définition d'un type d'import (clients, prospects) : champs cibles,
 * conversion d'une ligne en attributs, règles de validation, détection
 * des doublons et enregistrement.
 *
 * Une instance sert à un seul passage sur le fichier : les index
 * (membres, sources, doublons) sont chargés une fois par boot().
 */
abstract class Importer
{
    /** @var array<string, int> clé normalisée => id */
    protected array $duplicates = [];

    /** @var array<string, int> email ou nom normalisé => user id */
    protected array $members = [];

    /** @var array<string, int> nom normalisé => id */
    protected array $sources = [];

    /** @var array<string, mixed> */
    protected array $options = [];

    abstract public function entity(): string;

    abstract public function label(): string;

    /** Libellé singulier, pour les messages (« client », « prospect »). */
    abstract public function noun(): string;

    abstract public function createPermission(): string;

    abstract public function updatePermission(): string;

    abstract public function listUrl(): string;

    /** @return list<ImportField> */
    abstract public function fields(): array;

    /**
     * Valeurs brutes mappées (clé de champ => texte) → attributs du modèle.
     *
     * @param  array<string, string>  $values
     * @return array<string, mixed>
     *
     * @throws RowError
     */
    abstract public function normalize(array $values): array;

    /** @return array<string, mixed> */
    abstract public function rules(): array;

    /**
     * Clés de doublon d'une fiche (email, matricule, téléphone…).
     *
     * @param  array<string, mixed>  $attributes
     * @return list<string>
     */
    abstract public function duplicateKeys(array $attributes): array;

    /**
     * Crée la fiche, ou complète la fiche existante (seules les valeurs
     * fournies écrasent : une cellule vide ne vide jamais un champ).
     *
     * @param  array<string, mixed>  $attributes
     */
    abstract public function persist(array $attributes, ?int $existingId): Model;

    /**
     * Fiches existantes de l'agence : id => clés de doublon.
     *
     * @return iterable<int, list<string>>
     */
    abstract protected function existingKeys(): iterable;

    /**
     * Options de l'import (statut / responsable par défaut…) : règles.
     *
     * @return array<string, mixed>
     */
    public function optionRules(): array
    {
        return [];
    }

    /**
     * Ligne d'exemple du modèle de fichier (clé de champ => valeur).
     *
     * @return array<string, string>
     */
    abstract public function example(): array;

    /** @param  array<string, mixed>  $options */
    public function boot(array $options): void
    {
        $this->options = $options;
        $this->duplicates = [];

        foreach ($this->existingKeys() as $id => $keys) {
            foreach ($keys as $key) {
                $this->duplicates[$key] ??= (int) $id;
            }
        }

        $this->members = [];
        $tenant = app(TenantContext::class)->tenant();

        foreach ($tenant->users()->get(['users.id', 'users.name', 'users.email']) as $user) {
            $this->members[Str::lower($user->email)] = $user->id;
            $this->members[ImportField::normalizeHeader($user->name)] ??= $user->id;
        }

        $this->sources = LeadSource::query()->pluck('id', 'name')
            ->mapWithKeys(fn ($id, $name) => [ImportField::normalizeHeader((string) $name) => (int) $id])
            ->all();
    }

    /**
     * Fiche existante correspondant à l'une des clés.
     *
     * @param  list<string>  $keys
     */
    public function findDuplicate(array $keys): ?int
    {
        foreach ($keys as $key) {
            if (isset($this->duplicates[$key])) {
                return $this->duplicates[$key];
            }
        }

        return null;
    }

    /** @param  list<string>  $keys */
    public function remember(array $keys, int $id): void
    {
        foreach ($keys as $key) {
            $this->duplicates[$key] ??= $id;
        }
    }

    /**
     * Correspondance automatique : index de colonne => clé de champ.
     *
     * @param  list<string>  $headers
     * @return array<int, string>
     */
    public function guessMapping(array $headers): array
    {
        $mapping = [];

        foreach ($headers as $index => $header) {
            foreach ($this->fields() as $field) {
                if (! in_array($field->key, $mapping, true) && $field->matches($header)) {
                    $mapping[$index] = $field->key;

                    break;
                }
            }
        }

        return $mapping;
    }

    /** Responsable : email ou nom d'un membre de l'agence, sinon défaut. */
    protected function resolveOwner(?string $value): ?int
    {
        $value = Values::text($value);

        if ($value === null) {
            $default = $this->options['default_owner_id'] ?? null;

            return $default !== null ? (int) $default : null;
        }

        $id = $this->members[Str::lower($value)] ?? $this->members[ImportField::normalizeHeader($value)] ?? null;

        if ($id === null) {
            throw new RowError(["Responsable : « {$value} » n'est pas membre de l'agence (indiquez son email ou son nom)."]);
        }

        return $id;
    }

    /**
     * Source d'acquisition par son nom : créée à l'enregistrement si elle
     * n'existe pas encore (renvoie l'id, ou le nom à créer).
     */
    protected function resolveSource(?string $value): int|string|null
    {
        $value = Values::text($value);

        if ($value === null) {
            return null;
        }

        return $this->sources[ImportField::normalizeHeader($value)] ?? Str::limit($value, 100, '');
    }

    protected function sourceId(int|string|null $source): ?int
    {
        if ($source === null || is_int($source)) {
            return $source;
        }

        $key = ImportField::normalizeHeader($source);

        if (! isset($this->sources[$key])) {
            $this->sources[$key] = LeadSource::query()->create(['name' => $source])->id;
        }

        return $this->sources[$key];
    }

    /**
     * Retire les valeurs nulles (mise à jour : ne pas vider un champ).
     *
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    protected static function filled(array $attributes): array
    {
        return array_filter($attributes, fn ($v) => $v !== null && $v !== '');
    }
}
