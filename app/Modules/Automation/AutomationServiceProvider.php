<?php

declare(strict_types=1);

namespace App\Modules\Automation;

use App\Modules\Automation\Console\AutomationScanCommand;
use App\Modules\Automation\Services\AutomationService;
use App\Modules\CRM\Models\Client;
use App\Modules\CRM\Models\Lead;
use App\Modules\Events\Enums\EventStatus;
use App\Modules\Events\Models\Event;
use App\Modules\Finance\Enums\QuoteStatus;
use App\Modules\Finance\Models\Payment;
use App\Modules\Finance\Models\Quote;
use Illuminate\Support\ServiceProvider;

/**
 * Le module Automation est l'orchestrateur transverse : il observe les
 * modèles des autres modules (dépendance Automation → modules, jamais
 * l'inverse) et déclenche les règles (CDC §13).
 */
class AutomationServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/routes.php');

        if ($this->app->runningInConsole()) {
            $this->commands([AutomationScanCommand::class]);
        }

        $fire = fn (string $trigger) => function ($model) use ($trigger): void {
            app(AutomationService::class)->fire($trigger, $model);
        };

        Lead::created($fire('lead.created'));
        Client::created($fire('client.created'));
        Payment::created($fire('payment.received'));

        Quote::updated(function (Quote $quote): void {
            if (! $quote->wasChanged('status')) {
                return;
            }

            match ($quote->status) {
                QuoteStatus::Sent => app(AutomationService::class)->fire('quote.sent', $quote),
                QuoteStatus::Accepted => app(AutomationService::class)->fire('quote.accepted', $quote),
                default => null,
            };
        });

        Event::updated(function (Event $event): void {
            if (! $event->wasChanged('status')) {
                return;
            }

            match ($event->status) {
                EventStatus::Confirme => app(AutomationService::class)->fire('event.confirmed', $event),
                EventStatus::Cloture => app(AutomationService::class)->fire('event.completed', $event),
                default => null,
            };
        });
    }
}
