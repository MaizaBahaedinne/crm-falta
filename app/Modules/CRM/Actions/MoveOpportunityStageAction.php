<?php

declare(strict_types=1);

namespace App\Modules\CRM\Actions;

use App\Modules\CRM\Models\Opportunity;
use App\Modules\CRM\Models\PipelineStage;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Déplace une opportunité dans le pipeline. Chaque changement d'étape est
 * historisé (CDC §7.3). L'étape cible doit appartenir au même pipeline
 * (et donc au même tenant, garanti par le scope global).
 */
class MoveOpportunityStageAction
{
    public function execute(Opportunity $opportunity, PipelineStage $target, int $position = 0): void
    {
        if ($target->pipeline_id !== $opportunity->pipeline_id) {
            throw new InvalidArgumentException('L\'étape cible n\'appartient pas au pipeline de cette opportunité.');
        }

        $from = $opportunity->stage;

        if ($from?->id === $target->id) {
            $opportunity->update(['position' => $position]);

            return;
        }

        DB::transaction(function () use ($opportunity, $target, $position, $from): void {
            $opportunity->update([
                'stage_id' => $target->id,
                'position' => $position,
            ]);

            activity()
                ->performedOn($opportunity)
                ->causedBy(auth()->user())
                ->withProperties([
                    'from' => $from?->name,
                    'to' => $target->name,
                ])
                ->event('stage_changed')
                ->log("Étape : {$from?->name} → {$target->name}");
        });
    }
}
