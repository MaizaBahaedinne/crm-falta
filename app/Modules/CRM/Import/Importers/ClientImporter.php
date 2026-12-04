<?php

declare(strict_types=1);

namespace App\Modules\CRM\Import\Importers;

use App\Modules\CRM\Import\ImportField;
use App\Modules\CRM\Import\Values;
use App\Modules\CRM\Models\Client;
use App\Modules\CRM\Models\ClientContact;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Import de clients (entreprises et particuliers), avec leur contact
 * principal. Doublon = même email ou même matricule fiscal (comme à la
 * création manuelle, CDC §7.1).
 */
final class ClientImporter extends Importer
{
    private const TYPES = [
        Client::TYPE_COMPANY => ['Entreprise', 'Société', 'Societe', 'Personne morale', 'Professionnel', 'Pro', 'B2B', 'SARL', 'SA', 'SUARL'],
        Client::TYPE_INDIVIDUAL => ['Particulier', 'Personne physique', 'Individuel', 'B2C'],
    ];

    private const STATUSES = [
        'active' => ['Actif', 'Active', 'Oui'],
        'inactive' => ['Inactif', 'Inactive', 'Non'],
        'archived' => ['Archivé', 'Archive'],
    ];

    public function entity(): string
    {
        return 'clients';
    }

    public function label(): string
    {
        return 'Clients';
    }

    public function noun(): string
    {
        return 'client';
    }

    public function createPermission(): string
    {
        return 'clients.create';
    }

    public function updatePermission(): string
    {
        return 'clients.update';
    }

    public function listUrl(): string
    {
        return '/crm/clients';
    }

    public function fields(): array
    {
        return [
            new ImportField('name', 'Raison sociale / Nom', true, ['Nom', 'Nom client', 'Client', 'Raison sociale', 'Société', 'Societe', 'Entreprise', 'Company', 'Company name', 'Name', 'Nom complet']),
            new ImportField('type', 'Type', false, ['Type client', 'Catégorie', 'Forme'], 'Entreprise ou Particulier'),
            new ImportField('trade_name', 'Nom commercial', false, ['Enseigne', 'Marque', 'Trade name']),
            new ImportField('tax_id', 'Matricule fiscal', false, ['MF', 'Matricule', 'Identifiant fiscal', 'Tax ID', 'VAT', 'N° TVA', 'Numéro fiscal']),
            new ImportField('sector', "Secteur d'activité", false, ['Secteur', 'Activité', 'Industrie', 'Industry']),
            new ImportField('email', 'Email', false, ['E-mail', 'Mail', 'Courriel', 'Adresse email', 'Adresse e-mail']),
            new ImportField('phone', 'Téléphone', false, ['Tel', 'Tél', 'Phone', 'Mobile', 'GSM', 'Portable', 'Fixe', 'Numéro']),
            new ImportField('address', 'Adresse', false, ['Address', 'Rue', 'Adresse postale']),
            new ImportField('governorate', 'Gouvernorat', false, ['Région', 'Region', 'State', 'Province']),
            new ImportField('city', 'Ville', false, ['City', 'Localité', 'Commune', 'Délégation']),
            new ImportField('website', 'Site web', false, ['Site', 'Website', 'URL', 'Site internet']),
            new ImportField('status', 'Statut', false, ['Status', 'État', 'Etat'], 'Actif, Inactif ou Archivé'),
            new ImportField('source', "Source d'acquisition", false, ['Source', 'Origine', 'Canal', 'Provenance'], 'Créée si elle n\'existe pas'),
            new ImportField('owner', 'Commercial responsable', false, ['Commercial', 'Responsable', 'Owner', 'Assigné à', 'Chargé de compte', 'Account manager'], 'Email ou nom d\'un membre'),
            new ImportField('notes', 'Notes', false, ['Note', 'Commentaire', 'Commentaires', 'Remarques', 'Observations', 'Description']),
            new ImportField('contact_name', 'Nom du contact', false, ['Contact', 'Interlocuteur', 'Personne de contact', 'Contact principal'], null, 'Contact principal'),
            new ImportField('contact_role', 'Fonction du contact', false, ['Fonction', 'Poste', 'Titre'], null, 'Contact principal'),
            new ImportField('contact_email', 'Email du contact', false, ['Email contact', 'Mail contact'], null, 'Contact principal'),
            new ImportField('contact_phone', 'Téléphone du contact', false, ['Tel contact', 'Téléphone contact', 'Mobile contact', 'GSM contact'], null, 'Contact principal'),
        ];
    }

    public function optionRules(): array
    {
        return [
            'default_type' => ['required', Rule::in(array_keys(self::TYPES))],
            'default_status' => ['required', Rule::in(Client::STATUSES)],
        ];
    }

    public function normalize(array $values): array
    {
        return [
            'name' => Values::text($values['name'] ?? null),
            'type' => Values::choice($values['type'] ?? null, self::TYPES, 'Type'),
            'trade_name' => Values::text($values['trade_name'] ?? null),
            'tax_id' => Values::text($values['tax_id'] ?? null),
            'sector' => Values::text($values['sector'] ?? null),
            'email' => Values::email($values['email'] ?? null),
            'phone' => Values::text($values['phone'] ?? null),
            'address' => Values::text($values['address'] ?? null),
            'governorate' => Values::text($values['governorate'] ?? null),
            'city' => Values::text($values['city'] ?? null),
            'website' => Values::url($values['website'] ?? null),
            'status' => Values::choice($values['status'] ?? null, self::STATUSES, 'Statut'),
            'lead_source' => $this->resolveSource($values['source'] ?? null),
            'owner_id' => $this->resolveOwner($values['owner'] ?? null),
            'notes' => Values::text($values['notes'] ?? null),
            'contact_name' => Values::text($values['contact_name'] ?? null),
            'contact_role' => Values::text($values['contact_role'] ?? null),
            'contact_email' => Values::email($values['contact_email'] ?? null),
            'contact_phone' => Values::text($values['contact_phone'] ?? null),
        ];
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'trade_name' => ['nullable', 'string', 'max:255'],
            'tax_id' => ['nullable', 'string', 'max:50'],
            'sector' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:255'],
            'governorate' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'website' => ['nullable', 'url', 'max:255'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'contact_name' => ['nullable', 'string', 'max:255'],
            'contact_role' => ['nullable', 'string', 'max:100'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:50'],
        ];
    }

    public function duplicateKeys(array $attributes): array
    {
        return array_values(array_filter([
            isset($attributes['email']) ? 'email:'.$attributes['email'] : null,
            ($tax = Values::taxKey($attributes['tax_id'] ?? null)) !== null ? 'tax:'.$tax : null,
        ]));
    }

    protected function existingKeys(): iterable
    {
        foreach (Client::query()->select(['id', 'email', 'tax_id'])->cursor() as $client) {
            yield $client->id => $this->duplicateKeys([
                'email' => Values::email($client->email),
                'tax_id' => $client->tax_id,
            ]);
        }
    }

    public function persist(array $attributes, ?int $existingId): Model
    {
        $contact = [
            'name' => $attributes['contact_name'] ?? null,
            'role' => $attributes['contact_role'] ?? null,
            'email' => $attributes['contact_email'] ?? null,
            'phone' => $attributes['contact_phone'] ?? null,
        ];

        $data = array_diff_key($attributes, array_flip(['contact_name', 'contact_role', 'contact_email', 'contact_phone', 'lead_source']));
        $data['lead_source_id'] = $this->sourceId($attributes['lead_source'] ?? null);

        return DB::transaction(function () use ($data, $contact, $existingId): Client {
            if ($existingId !== null) {
                $client = Client::query()->findOrFail($existingId);
                $client->update(self::filled($data));
            } else {
                $client = Client::query()->create([
                    ...$data,
                    'type' => $data['type'] ?? $this->options['default_type'] ?? Client::TYPE_COMPANY,
                    'status' => $data['status'] ?? $this->options['default_status'] ?? 'active',
                ]);
            }

            $this->attachContact($client, $contact);

            return $client;
        });
    }

    public function example(): array
    {
        return [
            'name' => 'Société Exemple SARL',
            'type' => 'Entreprise',
            'tax_id' => '1234567/A/M/000',
            'sector' => 'Pharmaceutique',
            'email' => 'contact@exemple.tn',
            'phone' => '+216 71 000 000',
            'governorate' => 'Tunis',
            'city' => 'Les Berges du Lac',
            'status' => 'Actif',
            'source' => 'Salon',
            'contact_name' => 'Amel Ben Salah',
            'contact_role' => 'Responsable communication',
            'contact_email' => 'amel@exemple.tn',
        ];
    }

    /** @param  array{name: ?string, role: ?string, email: ?string, phone: ?string}  $contact */
    private function attachContact(Client $client, array $contact): void
    {
        if ($contact['name'] === null && $contact['email'] === null) {
            return;
        }

        $existing = $client->contacts()
            ->where(function ($q) use ($contact): void {
                $q->when($contact['email'] !== null, fn ($qq) => $qq->orWhere('email', $contact['email']))
                    ->when($contact['name'] !== null, fn ($qq) => $qq->orWhere('name', $contact['name']));
            })
            ->first();

        if ($existing instanceof ClientContact) {
            $existing->update(self::filled($contact));

            return;
        }

        $client->contacts()->create([
            ...$contact,
            'name' => $contact['name'] ?? $contact['email'],
            'is_primary' => ! $client->contacts()->exists(),
        ]);
    }
}
