<?php

declare(strict_types=1);

namespace App\Modules\Automation\Console;

use App\Core\Tenancy\Models\Tenant;
use App\Core\Tenancy\TenantContext;
use App\Modules\Automation\Jobs\RunAutomationJob;
use App\Modules\Automation\Models\AutomationRun;
use App\Modules\Automation\Services\AutomationService;
use App\Modules\Events\Enums\EventStatus;
use App\Modules\Events\Models\Event;
use App\Modules\Finance\Enums\InvoiceStatus;
use App\Modules\Finance\Models\Invoice;
use Illuminate\Console\Command;

/**
 * Déclencheurs planifiés (CDC §13) : factures en retard, événements à
 * J-7, et reprise des exécutions échouées (max 3 tentatives).
 * Lancée quotidiennement par le scheduler.
 */
class AutomationScanCommand extends Command
{
    protected $signature = 'automation:scan';

    protected $description = 'Déclenche invoice.overdue / event.upcoming et retente les runs échoués';

    public function handle(TenantContext $context, AutomationService $automation): int
    {
        Tenant::query()->each(function (Tenant $tenant) use ($context, $automation): void {
            $context->runFor($tenant, function () use ($automation): void {
                // Factures en retard
                Invoice::query()
                    ->whereIn('status', [InvoiceStatus::Issued, InvoiceStatus::PartiallyPaid])
                    ->whereNotNull('due_date')
                    ->whereDate('due_date', '<', now())
                    ->each(fn (Invoice $invoice) => $automation->fire('invoice.overdue', $invoice));

                // Événements dans les 7 prochains jours
                Event::query()
                    ->whereIn('status', [EventStatus::Confirme, EventStatus::Preparation])
                    ->whereBetween('starts_at', [now(), now()->addDays(7)])
                    ->each(fn (Event $event) => $automation->fire('event.upcoming', $event));

                // Reprise des échecs (CDC §13 : tentatives de reprise)
                AutomationRun::query()
                    ->where('status', AutomationRun::STATUS_FAILED)
                    ->where('attempts', '<', 3)
                    ->each(function (AutomationRun $run): void {
                        $run->update(['status' => AutomationRun::STATUS_PENDING]);
                        dispatch(new RunAutomationJob($run->id));
                    });
            });
        });

        return self::SUCCESS;
    }
}
