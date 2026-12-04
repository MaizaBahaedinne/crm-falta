<?php

declare(strict_types=1);

namespace App\Modules\Finance\Services;

use App\Core\Shared\Money;

/**
 * Calcul des totaux d'un document financier en bcmath (jamais de float,
 * CDC §9.3). Précision : 3 décimales (millimes TND).
 *
 * total = (somme des lignes) - remise + TVA((somme - remise) × taux)
 */
class TotalsCalculator
{
    /**
     * @param  list<array{quantity: numeric-string|float|int, unit_price: numeric-string|float|int}>  $items
     * @return array{lines: list<numeric-string>, subtotal: numeric-string, tax_amount: numeric-string, total: numeric-string}
     */
    public function compute(array $items, string $taxRate = '0', string $discountAmount = '0'): array
    {
        $lines = [];
        $subtotal = Money::of(0);

        foreach ($items as $item) {
            $lineTotal = bcmul(Money::of($item['quantity']), Money::of($item['unit_price']), 3);
            $lines[] = $lineTotal;
            $subtotal = bcadd($subtotal, $lineTotal, 3);
        }

        $base = bcsub($subtotal, Money::of($discountAmount), 3);

        if (bccomp($base, '0', 3) < 0) {
            $base = Money::of(0);
        }

        $taxAmount = bcdiv(bcmul($base, Money::of($taxRate, 2), 5), '100', 3);
        $total = bcadd($base, $taxAmount, 3);

        return [
            'lines' => $lines,
            'subtotal' => $subtotal,
            'tax_amount' => $taxAmount,
            'total' => $total,
        ];
    }
}
