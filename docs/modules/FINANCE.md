# Module Finance

> Phase 4 — CDC §9. Namespace : `App\Modules\Finance`. Routes : `/finance/*`, middleware `['web','auth','verified','tenant']`. **Aucune route de suppression** pour devis envoyés, factures et paiements (CDC §17).

## Périmètre livré

| Entité | Table | Détails |
|---|---|---|
| Devis | `quotes` + `quote_items` | Référence `DV-AAAA-NNNN`, **versions** (`version`/`parent_quote_id`), statuts draft→sent→accepted/refused/expired→archived, **snapshot figé à l'acceptation** (`accepted_snapshot`), PDF dompdf |
| Facture / Avoir | `invoices` + `invoice_items` | **Numérotation configurable par tenant** (`tenants.settings.invoice_prefix`, défaut FA ; avoirs AV), draft→issued→partially_paid→paid, échéance, PDF |
| Paiement | `payments` | Encaissements partiels, solde recalculé, **jamais supprimés** ; dépassement de solde refusé |
| Dépense | `expenses` | Engagée (`committed`) / payée (`paid`), liée événement/prestataire ; une dépense payée ne se supprime pas |
| Devises | `currencies` (globale) + `exchange_rates` | TND (3 déc.)/EUR/USD seedés par SystemSeeder ; **le taux utilisé est historisé sur chaque document** (`exchange_rate`, CDC §9.3) |

## Règles clés

- **Montants** : DECIMAL partout, calculs **bcmath** via `TotalsCalculator` et `App\Core\Shared\Money` (normalisation `numeric-string`). Jamais de float.
- **Taxes** : `tax_rate` par document, configurable — aucun taux tunisien codé en dur (CDC §9.2).
- **Acceptation de devis** : permission `quotes.approve`, fige un snapshot complet (lignes + totaux + auteur) ; le devis accepté est verrouillé, toute évolution = `QuoteService::newVersion()`.
- **Paiements** : `RecordPaymentAction` transactionnelle (CDC §1.1-12) — statut auto partially_paid/paid, test prioritaire §20-5 couvert.
- **Avoir** : `CreateCreditNoteAction` — document inverse lié (`parent_invoice_id`), montants négatifs.
- **Rentabilité** (CDC §9.4) : `ProfitabilityService` (implémente le contrat Core `EventProfitabilityProvider` pour éviter la dépendance Events→Finance) — CA facturé HT ≠ encaissé, dépenses engagées ≠ payées, coûts prestataires, marge brute et taux, conversion TND par les taux historisés. Affichée sur la fiche événement (visible avec `finance.view` uniquement).

## Permissions

`finance.view` (lecture), `quotes.create`, `quotes.approve`, `invoices.create` (factures, avoirs, dépenses), `payments.record` — déjà présentes dans `DefaultRoles` depuis la phase 1 (aucune resynchronisation nécessaire).

## UI

`resources/js/pages/finance/` : `quotes/Index` (création avec éditeur de lignes + aperçu des totaux), `quotes/Show` (transitions, PDF, nouvelle version, facturation), `invoices/Index`, `invoices/Show` (émission, paiements, solde, avoir, PDF), `expenses/Index`. PDF : `resources/views/pdf/{quote,invoice}.blade.php`. Sidebar : Devis, Factures, Dépenses.

## Tests

`tests/Feature/Finance/` : totaux exacts (CDC §20-4), snapshot + verrouillage + permission d'acceptation, versions, taux de change obligatoire et historisé, préfixe de facture configurable, paiements partiels/solde/statuts (CDC §20-5), permission payments.record, avoir inversé, dépenses payées non supprimables, rentabilité multi-devises, isolation inter-tenants, PDF.

## Reste pour plus tard

Budgets formels par événement (le CDC les liste — couvert partiellement par budget estimé/réel de l'événement), relances factures en retard (phase 5/6 avec notifications), gestion UI des taux de change (`exchange_rates` saisis à la main pour l'instant au niveau document), validation fiscale professionnelle avant production (CDC §9.2).
