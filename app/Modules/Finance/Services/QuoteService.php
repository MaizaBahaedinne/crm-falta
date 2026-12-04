<?php

declare(strict_types=1);

namespace App\Modules\Finance\Services;

use App\Modules\Finance\Enums\QuoteStatus;
use App\Modules\Finance\Models\Quote;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Création/mise à jour d'un devis avec ses lignes et totaux —
 * transactionnel (CDC §1.1-12). Un devis non-brouillon est verrouillé.
 */
class QuoteService
{
    public function __construct(
        private readonly TotalsCalculator $calculator,
        private readonly DocumentReferenceGenerator $references,
    ) {}

    /**
     * @param  array<string, mixed>  $attributes
     * @param  list<array<string, mixed>>  $items
     */
    public function create(array $attributes, array $items): Quote
    {
        return DB::transaction(function () use ($attributes, $items): Quote {
            $quote = new Quote($attributes);
            $this->references->saveWithReference($quote, 'DV');
            $this->syncItems($quote, $items);

            return $quote->refresh();
        });
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  list<array<string, mixed>>  $items
     */
    public function update(Quote $quote, array $attributes, array $items): Quote
    {
        if (! $quote->status->isEditable()) {
            throw ValidationException::withMessages([
                'status' => 'Seul un devis en brouillon peut être modifié. Créez une nouvelle version.',
            ]);
        }

        return DB::transaction(function () use ($quote, $attributes, $items): Quote {
            $quote->update($attributes);
            $quote->items()->delete();
            $this->syncItems($quote, $items);

            return $quote->refresh();
        });
    }

    /**
     * @param  list<array<string, mixed>>  $items
     */
    private function syncItems(Quote $quote, array $items): void
    {
        $totals = $this->calculator->compute(
            array_map(fn (array $i) => [
                'quantity' => $i['quantity'] ?? 1,
                'unit_price' => $i['unit_price'] ?? 0,
            ], $items),
            (string) $quote->tax_rate,
            (string) $quote->discount_amount,
        );

        foreach ($items as $index => $item) {
            $quote->items()->create([
                'label' => $item['label'],
                'description' => $item['description'] ?? null,
                'quantity' => (string) ($item['quantity'] ?? 1),
                'unit_price' => (string) ($item['unit_price'] ?? 0),
                'line_total' => $totals['lines'][$index],
                'position' => $index,
            ]);
        }

        $quote->forceFill([
            'subtotal' => $totals['subtotal'],
            'tax_amount' => $totals['tax_amount'],
            'total' => $totals['total'],
        ])->save();
    }

    /**
     * Nouvelle version d'un devis (CDC §9.1 — versions de devis).
     */
    public function newVersion(Quote $quote): Quote
    {
        if ($quote->status === QuoteStatus::Draft) {
            throw ValidationException::withMessages([
                'status' => 'Ce devis est encore en brouillon : modifiez-le directement.',
            ]);
        }

        return DB::transaction(function () use ($quote): Quote {
            $copy = new Quote($quote->only([
                'client_id', 'event_id', 'opportunity_id', 'currency',
                'exchange_rate', 'tax_rate', 'discount_amount', 'valid_until', 'notes',
            ]));
            $copy->forceFill([
                'version' => $quote->version + 1,
                'parent_quote_id' => $quote->id,
            ]);
            $this->references->saveWithReference($copy, 'DV');

            foreach ($quote->items as $item) {
                $copy->items()->create($item->only([
                    'label', 'description', 'quantity', 'unit_price', 'line_total', 'position',
                ]));
            }

            $copy->forceFill([
                'subtotal' => $quote->subtotal,
                'tax_amount' => $quote->tax_amount,
                'total' => $quote->total,
            ])->save();

            return $copy->refresh();
        });
    }
}
