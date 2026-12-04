<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <style>
        * { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1a1a1a; }
        h1 { font-size: 18px; margin: 0 0 2px; }
        .muted { color: #666; }
        .header { width: 100%; margin-bottom: 24px; }
        .header td { vertical-align: top; }
        .right { text-align: right; }
        table.items { width: 100%; border-collapse: collapse; margin-top: 16px; }
        table.items th { background: #f2f2f2; text-align: left; padding: 6px 8px; border-bottom: 2px solid #ddd; }
        table.items td { padding: 6px 8px; border-bottom: 1px solid #eee; }
        table.totals { margin-top: 12px; margin-left: auto; }
        table.totals td { padding: 3px 8px; }
        .grand { font-size: 13px; font-weight: bold; border-top: 2px solid #333; }
        .footer { margin-top: 32px; font-size: 9px; color: #888; }
    </style>
</head>
<body>
    <table class="header">
        <tr>
            <td>
                <h1>{{ $tenant->name }}</h1>
                <div class="muted">Devis</div>
            </td>
            <td class="right">
                <strong>{{ $quote->reference }}</strong><br>
                Version {{ $quote->version }}<br>
                Date : {{ $quote->created_at?->format('d/m/Y') }}<br>
                @if ($quote->valid_until)
                    Valable jusqu'au : {{ $quote->valid_until->format('d/m/Y') }}<br>
                @endif
            </td>
        </tr>
        <tr>
            <td colspan="2" style="padding-top: 12px;">
                <strong>Client :</strong> {{ $quote->client?->name }}
                @if ($quote->event)
                    <br><strong>Événement :</strong> {{ $quote->event->reference }} — {{ $quote->event->title }}
                @endif
            </td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th>Désignation</th>
                <th class="right">Qté</th>
                <th class="right">P.U. HT</th>
                <th class="right">Total HT</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($quote->items as $item)
                <tr>
                    <td>
                        {{ $item->label }}
                        @if ($item->description)
                            <br><span class="muted">{{ $item->description }}</span>
                        @endif
                    </td>
                    <td class="right">{{ rtrim(rtrim($item->quantity, '0'), '.') }}</td>
                    <td class="right">{{ number_format((float) $item->unit_price, 3, ',', ' ') }}</td>
                    <td class="right">{{ number_format((float) $item->line_total, 3, ',', ' ') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr><td>Sous-total HT</td><td class="right">{{ number_format((float) $quote->subtotal, 3, ',', ' ') }} {{ $quote->currency }}</td></tr>
        @if ((float) $quote->discount_amount > 0)
            <tr><td>Remise</td><td class="right">-{{ number_format((float) $quote->discount_amount, 3, ',', ' ') }} {{ $quote->currency }}</td></tr>
        @endif
        <tr><td>TVA ({{ rtrim(rtrim($quote->tax_rate, '0'), '.') }} %)</td><td class="right">{{ number_format((float) $quote->tax_amount, 3, ',', ' ') }} {{ $quote->currency }}</td></tr>
        <tr class="grand"><td>Total TTC</td><td class="right">{{ number_format((float) $quote->total, 3, ',', ' ') }} {{ $quote->currency }}</td></tr>
    </table>

    @if ($quote->notes)
        <p class="muted" style="margin-top: 20px;">{{ $quote->notes }}</p>
    @endif

    <div class="footer">
        {{ $tenant->name }} — Document généré par Falta Event OS le {{ now()->format('d/m/Y H:i') }}
    </div>
</body>
</html>
