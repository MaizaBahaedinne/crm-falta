<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Console;

use App\Core\Notifications\InAppNotification;
use App\Core\Notifications\NotificationCategory;
use App\Core\Notifications\Notifier;
use App\Core\Tenancy\Models\Tenant;
use App\Core\Tenancy\TenantContext;
use App\Models\User;
use App\Modules\Events\Enums\EventStatus;
use App\Modules\Events\Models\Event;
use App\Modules\Events\Models\EventStaff;
use App\Modules\Finance\Enums\InvoiceStatus;
use App\Modules\Finance\Models\Invoice;
use Illuminate\Console\Command;

/**
 * Notifications planifiées (quotidiennes) : factures tombées en retard la
 * veille, événements du lendemain. Une seule notification par sujet : on ne
 * vise que le jour de bascule, pas tout l'historique.
 */
class NotificationsScanCommand extends Command
{
    protected $signature = 'notifications:scan';

    protected $description = 'Notifie les factures passées en retard et les événements du lendemain';

    public function handle(TenantContext $context, Notifier $notifier): int
    {
        Tenant::query()->where('status', Tenant::STATUS_ACTIVE)->each(function (Tenant $tenant) use ($context, $notifier): void {
            $context->runFor($tenant, function () use ($tenant, $notifier): void {
                $finance = $notifier->membersWithPermission($tenant->id, 'finance.view');

                Invoice::query()
                    ->whereIn('status', [InvoiceStatus::Issued, InvoiceStatus::PartiallyPaid])
                    ->whereDate('due_date', today()->subDay())
                    ->each(fn (Invoice $invoice) => $notifier->send($finance, new InAppNotification(
                        NotificationCategory::Finance,
                        "Facture {$invoice->reference} en retard",
                        'Échéance dépassée depuis le '.$invoice->due_date?->format('d/m/Y').' · reste '.$invoice->balance().' '.$invoice->currency,
                        "/finance/invoices/{$invoice->id}",
                        'warning',
                        $tenant->id,
                    )));

                Event::query()
                    ->whereNotIn('status', [EventStatus::Annule, EventStatus::Cloture, EventStatus::Facturation])
                    ->whereDate('starts_at', today()->addDay())
                    ->each(function (Event $event) use ($tenant, $notifier): void {
                        $recipients = User::query()
                            ->whereIn('id', EventStaff::query()->where('event_id', $event->id)->pluck('user_id')->push($event->manager_id)->filter())
                            ->get();

                        $notifier->send($recipients, new InAppNotification(
                            NotificationCategory::Events,
                            "Demain : {$event->title}",
                            trim(($event->starts_at?->format('H:i') ?? '').' · '.($event->venue ?? $event->city ?? ''), ' ·'),
                            "/events/{$event->id}",
                            'info',
                            $tenant->id,
                        ));
                    });
            });
        });

        return self::SUCCESS;
    }
}
