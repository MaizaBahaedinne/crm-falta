<?php

declare(strict_types=1);

namespace App\Modules\CRM\Import\Importers;

use App\Modules\CRM\Import\ImportField;
use App\Modules\CRM\Import\RowError;
use App\Modules\CRM\Import\Values;
use App\Modules\CRM\Models\Lead;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

/**
 * Import de prospects. Doublon = même email ou même téléphone.
 * Le statut « converti » ne s'importe pas : la conversion crée le client
 * et l'opportunité dans l'application.
 */
final class LeadImporter extends Importer
{
    private const STATUSES = [
        Lead::STATUS_NEW => ['Nouveau', 'Nouvelle', 'New', 'À traiter'],
        Lead::STATUS_CONTACTED => ['Contacté', 'Contactée', 'Contacted', 'En cours'],
        Lead::STATUS_QUALIFIED => ['Qualifié', 'Qualifiée', 'Qualified'],
        Lead::STATUS_LOST => ['Perdu', 'Perdue', 'Lost', 'Abandonné'],
        Lead::STATUS_CONVERTED => ['Converti', 'Convertie', 'Converted', 'Gagné'],
    ];

    public function entity(): string
    {
        return 'leads';
    }

    public function label(): string
    {
        return 'Prospects';
    }

    public function noun(): string
    {
        return 'prospect';
    }

    public function createPermission(): string
    {
        return 'leads.create';
    }

    public function updatePermission(): string
    {
        return 'leads.update';
    }

    public function listUrl(): string
    {
        return '/crm/leads';
    }

    public function fields(): array
    {
        return [
            new ImportField('name', 'Nom du prospect', true, ['Nom', 'Nom complet', 'Prospect', 'Name', 'Full name', 'Contact', 'Nom et prénom', 'Nom prénom']),
            new ImportField('company', 'Société', false, ['Entreprise', 'Company', 'Organisation', 'Raison sociale']),
            new ImportField('email', 'Email', false, ['E-mail', 'Mail', 'Courriel', 'Adresse email']),
            new ImportField('phone', 'Téléphone', false, ['Tel', 'Tél', 'Phone', 'Mobile', 'GSM', 'Portable', 'Numéro']),
            new ImportField('source', 'Source', false, ['Origine', 'Canal', 'Provenance', "Source d'acquisition"], 'Créée si elle n\'existe pas'),
            new ImportField('event_type', "Type d'événement", false, ['Événement', 'Evenement', 'Type evenement', 'Event type', 'Besoin', 'Demande']),
            new ImportField('desired_date', 'Date souhaitée', false, ['Date', "Date de l'événement", 'Date événement', 'Date evenement', 'Event date'], 'JJ/MM/AAAA'),
            new ImportField('city', 'Ville', false, ['City', 'Lieu', 'Localité']),
            new ImportField('participants', 'Participants', false, ['Nombre de participants', 'Nb participants', 'Invités', 'Pax', 'Personnes']),
            new ImportField('budget_estimate', 'Budget estimé', false, ['Budget', 'Budget estimatif', 'Budget (TND)', 'Montant']),
            new ImportField('owner', 'Commercial responsable', false, ['Commercial', 'Responsable', 'Owner', 'Assigné à'], 'Email ou nom d\'un membre'),
            new ImportField('status', 'Statut', false, ['Status', 'État', 'Etat'], 'Nouveau, Contacté, Qualifié ou Perdu'),
            new ImportField('notes', 'Notes', false, ['Note', 'Commentaire', 'Commentaires', 'Remarques', 'Message', 'Description']),
        ];
    }

    public function optionRules(): array
    {
        return [
            'default_status' => ['required', Rule::in([Lead::STATUS_NEW, Lead::STATUS_CONTACTED, Lead::STATUS_QUALIFIED])],
        ];
    }

    public function normalize(array $values): array
    {
        $status = Values::choice($values['status'] ?? null, self::STATUSES, 'Statut');

        if ($status === Lead::STATUS_CONVERTED) {
            throw new RowError(['Statut : un prospect « converti » ne s\'importe pas (importez-le comme client).']);
        }

        return [
            'name' => Values::text($values['name'] ?? null),
            'company' => Values::text($values['company'] ?? null),
            'email' => Values::email($values['email'] ?? null),
            'phone' => Values::text($values['phone'] ?? null),
            'lead_source' => $this->resolveSource($values['source'] ?? null),
            'event_type' => Values::text($values['event_type'] ?? null),
            'desired_date' => Values::date($values['desired_date'] ?? null, 'Date souhaitée'),
            'city' => Values::text($values['city'] ?? null),
            'participants' => Values::integer($values['participants'] ?? null, 'Participants'),
            'budget_estimate' => Values::decimal($values['budget_estimate'] ?? null, 'Budget estimé'),
            'owner_id' => $this->resolveOwner($values['owner'] ?? null),
            'status' => $status,
            'notes' => Values::text($values['notes'] ?? null),
        ];
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'company' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'event_type' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'participants' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'budget_estimate' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    public function duplicateKeys(array $attributes): array
    {
        return array_values(array_filter([
            isset($attributes['email']) ? 'email:'.$attributes['email'] : null,
            ($phone = Values::phoneKey($attributes['phone'] ?? null)) !== null ? 'phone:'.$phone : null,
        ]));
    }

    protected function existingKeys(): iterable
    {
        foreach (Lead::query()->select(['id', 'email', 'phone'])->cursor() as $lead) {
            yield $lead->id => $this->duplicateKeys([
                'email' => Values::email($lead->email),
                'phone' => $lead->phone,
            ]);
        }
    }

    public function persist(array $attributes, ?int $existingId): Model
    {
        $data = array_diff_key($attributes, ['lead_source' => true]);
        $data['lead_source_id'] = $this->sourceId($attributes['lead_source'] ?? null);

        if ($existingId !== null) {
            $lead = Lead::query()->findOrFail($existingId);
            $lead->update(self::filled($data));

            return $lead;
        }

        return Lead::query()->create([
            ...$data,
            'status' => $data['status'] ?? $this->options['default_status'] ?? Lead::STATUS_NEW,
        ]);
    }

    public function example(): array
    {
        return [
            'name' => 'Karim Trabelsi',
            'company' => 'Atlas Pharma',
            'email' => 'karim@atlas.tn',
            'phone' => '+216 98 000 000',
            'source' => 'Site web',
            'event_type' => 'Séminaire',
            'desired_date' => '15/03/2027',
            'city' => 'Hammamet',
            'participants' => '120',
            'budget_estimate' => '45 000,000',
            'status' => 'Nouveau',
        ];
    }
}
