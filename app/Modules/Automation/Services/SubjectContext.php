<?php

declare(strict_types=1);

namespace App\Modules\Automation\Services;

use App\Modules\CRM\Models\Client;
use App\Modules\CRM\Models\Lead;
use App\Modules\Events\Models\Event;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Finance\Models\Payment;
use App\Modules\Finance\Models\Quote;
use Illuminate\Database\Eloquent\Model;

/**
 * Extrait les informations utiles d'un sujet pour les placeholders
 * ({{name}}, {{reference}}…) et le routage des actions (email du client,
 * responsable interne).
 */
class SubjectContext
{
    /**
     * @return array{label: string, reference: string|null, client_email: string|null, client_name: string|null, owner_id: int|null, url: string|null}
     */
    public function describe(Model $subject): array
    {
        return match (true) {
            $subject instanceof Lead => [
                'label' => $subject->name,
                'reference' => null,
                'client_email' => $subject->email,
                'client_name' => $subject->name,
                'owner_id' => $subject->owner_id,
                'url' => url('/crm/leads'),
            ],
            $subject instanceof Client => [
                'label' => $subject->name,
                'reference' => null,
                'client_email' => $subject->email,
                'client_name' => $subject->name,
                'owner_id' => $subject->owner_id,
                'url' => url("/crm/clients/{$subject->id}"),
            ],
            $subject instanceof Quote => [
                'label' => "Devis {$subject->reference}",
                'reference' => $subject->reference,
                'client_email' => $subject->client?->email,
                'client_name' => $subject->client?->name,
                'owner_id' => null,
                'url' => url("/finance/quotes/{$subject->id}"),
            ],
            $subject instanceof Invoice => [
                'label' => "Facture {$subject->reference}",
                'reference' => $subject->reference,
                'client_email' => $subject->client?->email,
                'client_name' => $subject->client?->name,
                'owner_id' => null,
                'url' => url("/finance/invoices/{$subject->id}"),
            ],
            $subject instanceof Payment => $this->describe($subject->invoice()->withoutGlobalScopes()->firstOrFail()),
            $subject instanceof Event => [
                'label' => "{$subject->reference} — {$subject->title}",
                'reference' => $subject->reference,
                'client_email' => $subject->client?->email,
                'client_name' => $subject->client?->name,
                'owner_id' => $subject->manager_id,
                'url' => url("/events/{$subject->id}"),
            ],
            default => [
                'label' => class_basename($subject).' #'.$subject->getKey(),
                'reference' => null,
                'client_email' => null,
                'client_name' => null,
                'owner_id' => null,
                'url' => null,
            ],
        };
    }

    /**
     * Remplace les placeholders {{name}}, {{reference}}, {{label}}.
     *
     * @param  array{label: string, reference: string|null, client_name: string|null}  $context
     */
    public function interpolate(string $text, array $context): string
    {
        return str_replace(
            ['{{name}}', '{{ name }}', '{{reference}}', '{{ reference }}', '{{label}}', '{{ label }}'],
            [
                $context['client_name'] ?? '', $context['client_name'] ?? '',
                $context['reference'] ?? '', $context['reference'] ?? '',
                $context['label'], $context['label'],
            ],
            $text,
        );
    }
}
