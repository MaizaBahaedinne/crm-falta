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
                <div class="muted">{{ $invoice->type === 'credit_note' ? 'Avoir' : 'Facture' }}</div>
            </td>
            <td class="right">
                <strong>{{ $invoice->reference }}</strong><br>
                @if ($invoice->issue_date)
                    Date d'émission : {{ $invoice->issue_date->format('d/m/Y') }}<br>
                @endif
                @if ($invoice->due_date)
                    Échéance : {{ $invoice->due_date->format('d/m/Y') }}<br>
                @endif
            </td>
        </tr>
        <tr>
            <td colspan="2" style="padding-top: 12px;">
                <strong>Client :</strong> {{ $invoice->client?->name }}
                @if ($invoice->event)
                    <br><strong>Événement :</strong> {{ $invoice->event->reference }} — {{ $invoice->event->title }}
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
            @foreach ($invoice->items as $item)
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
        <tr><td>Sous-total HT</td><td class="right">{{ number_format((float) $invoice->subtotal, 3, ',', ' ') }} {{ $invoice->currency }}</td></tr>
        @if ((float) $invoice->discount_amount != 0)
            <tr><td>Remise</td><td class="right">-{{ number_format((float) $invoice->discount_amount, 3, ',', ' ') }} {{ $invoice->currency }}</td></tr>
        @endif
        <tr><td>TVA ({{ rtrim(rtrim($invoice->tax_rate, '0'), '.') }} %)</td><td class="right">{{ number_format((float) $invoice->tax_amount, 3, ',', ' ') }} {{ $invoice->currency }}</td></tr>
        <tr class="grand"><td>Total TTC</td><td class="right">{{ number_format((float) $invoice->total, 3, ',', ' ') }} {{ $invoice->currency }}</td></tr>
        @if ((float) $invoice->paid_amount > 0)
            <tr><td>Payé</td><td class="right">{{ number_format((float) $invoice->paid_amount, 3, ',', ' ') }} {{ $invoice->currency }}</td></tr>
            <tr><td><strong>Solde</strong></td><td class="right"><strong>{{ number_format((float) $invoice->balance(), 3, ',', ' ') }} {{ $invoice->currency }}</strong></td></tr>
        @endif
    </table>

    @if ($invoice->notes)
        <p class="muted" style="margin-top: 20px;">{{ $invoice->notes }}</p>
    @endif

    <div class="footer">
        {{ $tenant->name }} — Document généré par Falta Event OS le {{ now()->format('d/m/Y H:i') }}
    </div>
</body>
</html>
