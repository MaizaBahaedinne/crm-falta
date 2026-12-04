<?php

declare(strict_types=1);

namespace App\Core\SaaS\Console;

use App\Core\SaaS\Services\SubscriptionService;
use Illuminate\Console\Command;

class RunSaasBillingCommand extends Command
{
    protected $signature = 'saas:billing';

    protected $description = 'Fins d\'essai, renouvellements, résiliations et retards de paiement des abonnements';

    public function handle(SubscriptionService $subscriptions): int
    {
        $stats = $subscriptions->runBilling();

        $this->info(sprintf(
            'Essais terminés : %d · Renouvellements : %d · Résiliations effectives : %d · En retard : %d',
            $stats['trials_ended'],
            $stats['renewed'],
            $stats['expired'],
            $stats['past_due'],
        ));

        return self::SUCCESS;
    }
}
