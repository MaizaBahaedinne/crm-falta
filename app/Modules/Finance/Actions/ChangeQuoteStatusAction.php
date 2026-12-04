<?php

declare(strict_types=1);

namespace App\Modules\Finance\Actions;

use App\Models\User;
use App\Modules\Finance\Enums\QuoteStatus;
use App\Modules\Finance\Models\Quote;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Transition de statut d'un devis (CDC §9.1). L'acceptation exige la
 * permission quotes.approve et fige une copie du devis
 * (accepted_snapshot) — la version acceptée ne change plus jamais.
 */
class ChangeQuoteStatusAction
{
    public function execute(Quote $quote, QuoteStatus $target, User $actor): void
    {
        if (! $quote->status->canTransitionTo($target)) {
            throw ValidationException::withMessages([
                'status' => "Transition impossible : {$quote->status->label()} → {$target->label()}.",
            ]);
        }

        if ($target === QuoteStatus::Accepted && ! $actor->can('quotes.approve')) {
            throw new AuthorizationException('Permission quotes.approve requise.');
        }

        $from = $quote->status;

        DB::transaction(function () use ($quote, $target, $from, $actor): void {
            $changes = ['status' => $target];

            if ($target === QuoteStatus::Accepted) {
                $changes['accepted_at'] = now();
                $changes['accepted_snapshot'] = [
                    'reference' => $quote->reference,
                    'version' => $quote->version,
                    'client_id' => $quote->client_id,
                    'currency' => $quote->currency,
                    'exchange_rate' => $quote->exchange_rate,
                    'tax_rate' => $quote->tax_rate,
                    'discount_amount' => $quote->discount_amount,
                    'subtotal' => $quote->subtotal,
                    'tax_amount' => $quote->tax_amount,
                    'total' => $quote->total,
                    'items' => $quote->items->map(fn ($i) => $i->only([
                        'label', 'description', 'quantity', 'unit_price', 'line_total',
                    ]))->all(),
                    'accepted_by' => $actor->id,
                    'accepted_at' => now()->toIso8601String(),
                ];
            }

            $quote->forceFill($changes)->save();

            activity()
                ->performedOn($quote)
                ->causedBy($actor)
                ->withProperties(['from' => $from->value, 'to' => $target->value])
                ->event('status_changed')
                ->log("Devis {$quote->reference} : {$from->label()} → {$target->label()}");
        });
    }
}
