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
        .stamp { display: inline-block; padding: 4px 10px; border: 2px solid #15803d; color: #15803d; font-weight: bold; margin-top: 12px; }
        .footer { margin-top: 32px; font-size: 9px; color: #888; }
    </style>
</head>
<body>
    <table class="header">
        <tr>
            <td>
                <h1>{{ $seller['name'] }}</h1>
                @if (! empty($seller['address']))<div class="muted">{{ $seller['address'] }}</div>@endif
                @if (! empty($seller['tax_id']))<div class="muted">Matricule fiscal : {{ $seller['tax_id'] }}</div>@endif
                @if (! empty($seller['email']))<div class="muted">{{ $seller['email'] }}</div>@endif
            </td>
            <td class="right">
                <strong>Facture {{ $invoice->number }}</strong><br>
                Date d'émission : {{ $invoice->issued_at->format('d/m/Y') }}<br>
                Échéance : {{ $invoice->due_at->format('d/m/Y') }}
            </td>
        </tr>
        <tr>
            <td colspan="2" style="padding-top: 12px;">
                <strong>Client :</strong> {{ $invoice->tenant?->name }}
            </td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th>Désignation</th>
                <th>Période</th>
                <th class="right">Montant HT</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Abonnement Falta Event OS — plan {{ $invoice->plan_name }}</td>
                <td>{{ $invoice->period_start->format('d/m/Y') }} → {{ $invoice->period_end->format('d/m/Y') }}</td>
                <td class="right">{{ number_format((float) $invoice->amount, 3, ',', ' ') }} {{ $invoice->currency }}</td>
            </tr>
        </tbody>
    </table>

    <table class="totals">
        <tr><td>Total HT</td><td class="right">{{ number_format((float) $invoice->amount, 3, ',', ' ') }} {{ $invoice->currency }}</td></tr>
        <tr><td>TVA ({{ rtrim(rtrim((string) $invoice->tax_rate, '0'), '.') }} %)</td><td class="right">{{ number_format((float) $invoice->tax_amount, 3, ',', ' ') }} {{ $invoice->currency }}</td></tr>
        @if ((float) $invoice->stamp_duty > 0)
            <tr><td>Droit de timbre</td><td class="right">{{ number_format((float) $invoice->stamp_duty, 3, ',', ' ') }} {{ $invoice->currency }}</td></tr>
        @endif
        <tr class="grand"><td>Total TTC</td><td class="right">{{ number_format((float) $invoice->total, 3, ',', ' ') }} {{ $invoice->currency }}</td></tr>
    </table>

    @if ($invoice->status === 'paid')
        <div class="stamp">PAYÉE le {{ $invoice->paid_at?->format('d/m/Y') }}</div>
    @elseif ($invoice->status === 'void')
        <div class="stamp" style="border-color:#b91c1c;color:#b91c1c;">ANNULÉE</div>
    @elseif (! empty($seller['bank']))
        <p style="margin-top: 20px;"><strong>Règlement par virement :</strong> {{ $seller['bank'] }}</p>
    @endif

    <div class="footer">
        {{ $seller['name'] }} — Facture d'abonnement générée par Falta Event OS le {{ now()->format('d/m/Y H:i') }}
    </div>
</body>
</html>
