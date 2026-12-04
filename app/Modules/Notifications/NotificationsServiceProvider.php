<?php

declare(strict_types=1);

namespace App\Modules\Notifications;

use App\Core\Notifications\InAppNotification;
use App\Core\Notifications\NotificationCategory;
use App\Core\Notifications\Notifier;
use App\Models\User;
use App\Modules\Automation\Models\Task;
use App\Modules\CRM\Models\Client;
use App\Modules\CRM\Models\Lead;
use App\Modules\CRM\Models\Opportunity;
use App\Modules\Events\Enums\EventStatus;
use App\Modules\Events\Models\Event;
use App\Modules\Events\Models\EventStaff;
use App\Modules\Finance\Enums\QuoteStatus;
use App\Modules\Finance\Models\Payment;
use App\Modules\Finance\Models\Quote;
use App\Modules\Marketing\Enums\CampaignStatus;
use App\Modules\Marketing\Models\Campaign;
use App\Modules\Notifications\Console\NotificationsScanCommand;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Number;
use Illuminate\Support\ServiceProvider;

/**
 * Déclencheurs des notifications internes. Comme Automation, ce module
 * observe les modèles des autres modules (dépendance Notifications → modules,
 * jamais l'inverse) ; l'envoi passe par le Notifier du Core.
 */
class NotificationsServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([NotificationsScanCommand::class]);
        }

        $this->assignments();
        $this->events();
        $this->finance();
        $this->marketing();
    }

    /** Attributions : prospect, client, opportunité, tâche. */
    private function assignments(): void
    {
        $assigned = function (string $column, callable $build, bool $creating): \Closure {
            return function (Model $model) use ($column, $build, $creating): void {
                if ((! $creating && ! $model->wasChanged($column)) || $model->getAttribute($column) === null) {
                    return;
                }

                $user = User::query()->find($model->getAttribute($column));
                [$title, $url] = $build($model);

                $this->notify($user, new InAppNotification(
                    NotificationCategory::Assignments, $title, null, $url, 'info', (int) $model->getAttribute('tenant_id'), $this->actorName(),
                ));
            };
        };

        // Écouteurs created / updated séparés : wasRecentlyCreated reste vrai
        // sur l'instance après sa création et fausserait la détection.
        $watch = function (string $model, string $column, callable $build) use ($assigned): void {
            $model::created($assigned($column, $build, true));
            $model::updated($assigned($column, $build, false));
        };

        $watch(Lead::class, 'owner_id', fn (Lead $l) => ["Prospect qui vous est attribué : {$l->name}", '/crm/leads']);
        $watch(Client::class, 'owner_id', fn (Client $c) => ["Client qui vous est attribué : {$c->name}", "/crm/clients/{$c->id}"]);
        $watch(Opportunity::class, 'owner_id', fn (Opportunity $o) => ["Opportunité qui vous est attribuée : {$o->title}", '/crm/pipeline']);
        $watch(Task::class, 'assignee_id', fn (Task $t) => ["Nouvelle tâche : {$t->title}".($t->due_date ? ' (échéance '.$t->due_date->format('d/m/Y').')' : ''), '/dashboard']);
    }

    /** Événements : affectations et changements de statut. */
    private function events(): void
    {
        EventStaff::created(function (EventStaff $staff): void {
            $event = Event::query()->find($staff->event_id);

            if ($event === null) {
                return;
            }

            $this->notify(User::query()->find($staff->user_id), new InAppNotification(
                NotificationCategory::Events,
                "Vous êtes affecté à l'événement {$event->title}",
                trim(($staff->role ? "Rôle : {$staff->role}. " : '').($event->starts_at ? 'Le '.$event->starts_at->format('d/m/Y à H:i') : '')) ?: null,
                "/events/{$event->id}",
                'info',
                $event->tenant_id,
                $this->actorName(),
            ));
        });

        $managerAssigned = function (Event $event): void {
            if ($event->manager_id !== null) {
                $this->notify(User::query()->find($event->manager_id), new InAppNotification(
                    NotificationCategory::Events, "Vous êtes responsable de l'événement {$event->title}", $event->reference, "/events/{$event->id}", 'info', $event->tenant_id, $this->actorName(),
                ));
            }
        };

        Event::created($managerAssigned);

        Event::updated(function (Event $event) use ($managerAssigned): void {
            if ($event->wasChanged('manager_id')) {
                $managerAssigned($event);
            }

            if (! $event->wasChanged('status')) {
                return;
            }

            $level = match ($event->status) {
                EventStatus::Confirme => 'success',
                EventStatus::Annule => 'danger',
                default => 'info',
            };

            $recipients = User::query()
                ->whereIn('id', EventStaff::query()->where('event_id', $event->id)->pluck('user_id'))
                ->get()
                ->when($event->manager_id !== null, fn ($users) => $users->push(User::query()->find($event->manager_id)));

            $this->notify($recipients, new InAppNotification(
                NotificationCategory::Events, "{$event->title} : {$event->status->label()}", $event->reference, "/events/{$event->id}", $level, $event->tenant_id, $this->actorName(),
            ));
        });
    }

    /** Finance : paiements reçus et devis acceptés (membres avec finance.view). */
    private function finance(): void
    {
        Payment::created(function (Payment $payment): void {
            $invoice = $payment->invoice;

            $this->notify($this->notifier()->membersWithPermission($payment->tenant_id, 'finance.view'), new InAppNotification(
                NotificationCategory::Finance,
                'Paiement reçu : '.$this->money($payment->amount, $invoice?->currency),
                $invoice ? "Facture {$invoice->reference}" : null,
                $invoice ? "/finance/invoices/{$invoice->id}" : null,
                'success',
                $payment->tenant_id,
                $this->actorName(),
            ));
        });

        Quote::updated(function (Quote $quote): void {
            if (! $quote->wasChanged('status') || $quote->status !== QuoteStatus::Accepted) {
                return;
            }

            $this->notify($this->notifier()->membersWithPermission($quote->tenant_id, 'finance.view'), new InAppNotification(
                NotificationCategory::Finance,
                "Devis {$quote->reference} accepté",
                $this->money($quote->total, $quote->currency).' TTC',
                "/finance/quotes/{$quote->id}",
                'success',
                $quote->tenant_id,
                $this->actorName(),
            ));
        });
    }

    /** Marketing : fin d'envoi d'une campagne. */
    private function marketing(): void
    {
        Campaign::updated(function (Campaign $campaign): void {
            if (! $campaign->wasChanged('status') || $campaign->status !== CampaignStatus::Sent) {
                return;
            }

            $this->notify($this->notifier()->membersWithPermission($campaign->tenant_id, 'marketing.manage'), new InAppNotification(
                NotificationCategory::Marketing,
                "Campagne « {$campaign->name} » envoyée",
                "{$campaign->sent_count} envoi(s)".($campaign->failed_count > 0 ? ", {$campaign->failed_count} échec(s)" : ''),
                "/marketing/campaigns/{$campaign->id}",
                $campaign->failed_count > 0 ? 'warning' : 'success',
                $campaign->tenant_id,
            ));
        });
    }

    /** @param  User|iterable<User|null>|null  $recipients */
    private function notify(User|iterable|null $recipients, InAppNotification $notification): void
    {
        $this->notifier()->send($recipients, $notification);
    }

    private function notifier(): Notifier
    {
        return app(Notifier::class);
    }

    private function actorName(): ?string
    {
        $user = Auth::user();

        return $user instanceof User ? $user->name : null;
    }

    private function money(?string $amount, ?string $currency): string
    {
        return Number::format((float) $amount, precision: 3, locale: 'fr').' '.($currency ?? 'TND');
    }
}
