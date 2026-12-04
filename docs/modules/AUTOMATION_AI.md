# Modules Automation & IA

> Phase 6 — CDC §13 (moteur de workflows) et §14 (IA). Namespaces : `App\Modules\Automation`, `App\Modules\AI`.

## Automatisation (CDC §13)

**Règle = déclencheur → délai optionnel → action.** Gestion : `/automation` (permission `settings.manage`).

| Déclencheurs | Source |
|---|---|
| `lead.created`, `client.created`, `payment.received` | Observers `created` |
| `quote.sent`, `quote.accepted`, `event.confirmed`, `event.completed` | Observers `updated` (changement de statut) |
| `invoice.overdue`, `event.upcoming` (J-7) | Commande `automation:scan` (scheduler, 07:00) |

| Actions | Paramètres |
|---|---|
| `email` | to (client/owner/custom), subject, body — placeholders `{{name}}`, `{{reference}}`, `{{label}}` |
| `task` | title, due_in_days → table `tasks`, assignée au responsable du sujet |
| `notify` | message → notification database au responsable |

Garanties : exécution **en arrière-plan** (`RunAutomationJob` tenant-aware), **historique complet** (`automation_runs` : statut, sortie, erreur, tentatives), **reprise automatique** des échecs (max 3, via le scan), **anti-boucle** (les actions n'émettent jamais de nouveau déclencheur), **dédoublonnage** (une règle ne se rejoue pas pour le même sujet — indispensable aux scans quotidiens), aucun déclenchement hors contexte tenant. Le module Automation est l'orchestrateur : dépendance Automation → autres modules, jamais l'inverse.

## IA (CDC §14)

- **`AIProvider`** (interface) → `AnthropicProvider` (API messages, modèle `ANTHROPIC_MODEL`, défaut `claude-sonnet-5-5`). Changer de fournisseur = une liaison dans `AIServiceProvider`. Clé : `ANTHROPIC_API_KEY` (.env serveur) ; sans clé, message clair, aucune requête.
- **Assistant de proposition** (`/ai/proposal`, permission `opportunities.create`) : type/participants/ville/budget/date → proposition Markdown (concepts recommandés **ancrés sur le catalogue réel du tenant**, ressources, planning, budget indicatif, texte commercial). Historique des 10 dernières, bouton copier.
- **Journalisation** (`ai_interactions`) : prompt, réponse, modèle, tokens in/out (suivi des coûts), statut/erreur. **Limite : 20 requêtes/jour/tenant.**
- **Garde-fous CDC** : l'IA génère du texte uniquement — elle ne valide aucun devis, n'envoie rien, ne modifie aucune donnée (garanti par construction) ; le prompt système impose des propositions indicatives.

## Tests

`tests/Feature/Automation` : email avec placeholders au lead créé, tâche sur devis accepté, notification responsable, dédoublonnage + règles inactives, scan retards/J-7 idempotent, permission + isolation. `tests/Feature/AI` : fournisseur factice (aucun appel réseau), ancrage catalogue, journalisation/tokens, non-configuré → erreur claire, limite quotidienne, permission + isolation de l'historique.
