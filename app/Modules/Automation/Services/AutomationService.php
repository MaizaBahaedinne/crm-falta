<?php

declare(strict_types=1);

namespace App\Modules\Automation\Services;

use App\Core\SaaS\Enums\Feature;
use App\Core\SaaS\Services\Entitlements;
use App\Core\Shared\BulkOperation;
use App\Core\Tenancy\TenantContext;
use App\Modules\Automation\Jobs\RunAutomationJob;
use App\Modules\Automation\Models\AutomationRule;
use App\Modules\Automation\Models\AutomationRun;
use Illuminate\Database\Eloquent\Model;

/**
 * Point d'entrée du moteur (CDC §13) : pour un déclencheur et un sujet,
 * crée un run par règle active et lance l'exécution en arrière-plan.
 * Protection anti-boucle : les actions du moteur ne déclenchent jamais
 * de nouveau cycle pendant une exécution.
 */
class AutomationService
{
    private static bool $executing = false;

    public function fire(string $trigger, Model $subject): void
    {
        if (self::$executing) {
            return; // anti-boucle (CDC §13)
        }

        // Import de masse sans automatisations demandées.
        if (BulkOperation::mutesAutomations()) {
            return;
        }

        // Jamais d'automatisation hors contexte tenant (seeders globaux,
        // commandes plateforme…).
        if (! app(TenantContext::class)->has()) {
            return;
        }

        // Module non inclus dans le plan de l'agence (phase 8).
        if (! app(Entitlements::class)->hasFeature(Feature::Automation)) {
            return;
        }

        $rules = AutomationRule::query()
            ->where('trigger', $trigger)
            ->where('is_active', true)
            ->get();

        foreach ($rules as $rule) {
            // Dédoublonnage : un même sujet ne redéclenche pas une règle
            // déjà exécutée (essentiel pour les scans quotidiens
            // invoice.overdue / event.upcoming).
            $already = AutomationRun::query()
                ->where('rule_id', $rule->id)
                ->where('subject_type', $subject->getMorphClass())
                ->where('subject_id', $subject->getKey())
                ->whereIn('status', [AutomationRun::STATUS_SUCCESS, AutomationRun::STATUS_PENDING])
                ->exists();

            if ($already) {
                continue;
            }

            $run = AutomationRun::query()->create([
                'rule_id' => $rule->id,
                'trigger' => $trigger,
                'subject_type' => $subject->getMorphClass(),
                'subject_id' => (int) $subject->getKey(),
            ]);

            $job = new RunAutomationJob($run->id);

            if ($rule->delay_minutes > 0) {
                dispatch($job->delay(now()->addMinutes($rule->delay_minutes)));
            } else {
                dispatch($job);
            }
        }
    }

    /**
     * Exécute une closure en inhibant les déclencheurs (anti-boucle).
     *
     * @template TReturn
     *
     * @param  callable(): TReturn  $callback
     * @return TReturn
     */
    public static function withoutTriggers(callable $callback): mixed
    {
        self::$executing = true;

        try {
            return $callback();
        } finally {
            self::$executing = false;
        }
    }
}
