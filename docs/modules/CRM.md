# Module CRM

> Phase 2 — CDC §7. Namespace : `App\Modules\CRM`. Routes : préfixe `/crm`, middleware `['web','auth','verified','tenant']`.

## Périmètre

| Entité | Table | Détails |
|---|---|---|
| Client | `clients` | Entreprise/particulier, matricule fiscal, gouvernorat, source, commercial (`owner_id`), statut, soft delete, **historique** (activitylog) |
| Contact | `client_contacts` | Contacts multiples par client, contact principal |
| Prospect (Lead) | `leads` | Demande entrante : type d'événement, date souhaitée, participants, budget estimé (DECIMAL 12,3) ; statuts new/contacted/qualified/converted/lost |
| Source | `lead_sources` | Par tenant, seedée par défaut |
| Pipeline | `pipelines` + `pipeline_stages` | 1 pipeline par défaut / tenant, **8 étapes du CDC §7.3** (Gagné `is_won`, Perdu `is_lost`) |
| Opportunité | `opportunities` | Montant DECIMAL TND, étape, client, lead d'origine, position Kanban, soft delete |

## Points d'architecture

- **Création d'un tenant** : le Core émet `TenantCreated` ; le listener `SeedCrmDefaults` crée pipeline + sources (`CrmDefaultsService`, idempotent). Commande de rattrapage : `php artisan crm:sync-defaults`.
- **Conversion d'un prospect** (`ConvertLeadAction`, transactionnelle) : crée client (+ contact principal si entreprise) + opportunité en 1ère étape, marque le lead `converted` et le **conserve** avec ses liens (CDC §7.2). Une 2ᵉ conversion est refusée par la policy.
- **Déplacement d'opportunité** (`MoveOpportunityStageAction`) : vérifie que l'étape appartient au même pipeline, **historise** chaque changement (`activity_log`, event `stage_changed`, propriétés from/to).
- **Doublons clients** (CDC §7.1) : à la création/édition, email ou matricule fiscal déjà existants → erreur `duplicate`, contournable avec `force=true` (choix explicite de l'utilisateur).
- **Export CSV** : flux natif (`ClientsExportController`), séparateur `;`, BOM UTF-8, scope tenant garanti. Réimportable tel quel par le module d'import (ci-dessous).
- **Permissions** : `clients.*`, `leads.*` (+`leads.convert`), `opportunities.*` (+`opportunities.move`) — voir `DefaultRoles`. Après ajout de permissions : `php artisan db:seed --class=SystemSeeder` puis `php artisan tenants:sync-roles`.

## Import CSV (clients, prospects)

Assistant en 4 étapes, `/crm/imports` (boutons « Importer CSV » sur les listes) — `ImportsController`, `app/Modules/CRM/Import/`, table `imports`.

1. **Envoi** du fichier (CSV/TXT/TSV, 10 Mo, 10 000 lignes max) : encodage détecté (UTF-8, sinon Windows-1252 = Excel français), BOM retiré, séparateur détecté (`;` `,` tabulation `|`), lignes vides ignorées. Modèle téléchargeable par type (`/crm/imports/template/{clients|leads}`). Pas de `.xlsx` (aucune dépendance ajoutée) : « Enregistrer sous › CSV ».
2. **Correspondance des colonnes** proposée d'après les en-têtes (synonymes FR/EN, sans accents ni ponctuation — cf. `ImportField`) ; un champ ne peut recevoir qu'une colonne, les champs obligatoires doivent être associés.
3. **Analyse à blanc** (`ImportProcessor::preview`) : même parcours que l'import réel, sans écriture → nombre de fiches à créer / compléter / doublons ignorés / lignes rejetées avec le motif, nouvelles sources. Toute modification des paramètres impose une nouvelle analyse.
4. **Import** : immédiat jusqu'à 500 lignes, au-delà `RunImportJob` (file `database`, vidée chaque minute par le scheduler) avec barre de progression et notification de fin. Une ligne en erreur n'interrompt rien : elle est recopiée dans un **fichier des lignes rejetées** (colonnes d'origine + n° de ligne + erreur) à corriger et réimporter.

Règles :

- **Doublons** : clients = même email ou matricule fiscal (comme la saisie manuelle) ; prospects = même email ou téléphone (comparé sans espaces ni +216). Doublons internes au fichier détectés aussi. Stratégies : ignorer (défaut), compléter la fiche existante (droit `*.update` requis ; une cellule vide ne vide jamais un champ), créer quand même.
- **Conversions** : type/statut par libellés français (Entreprise, Société, Particulier ; Actif ; Nouveau, Contacté, Qualifié, Perdu — « Converti » refusé), dates `JJ/MM/AAAA` ou `AAAA-MM-JJ`, montants `12 500,000` / `12,500.50` / `3000 DT`, site web sans `https://`, responsable par **email ou nom** d'un membre de l'agence (inconnu ⇒ ligne rejetée), source par nom (créée si absente), contact principal du client (nom, fonction, email, téléphone).
- **Valeurs par défaut** : responsable, statut, type (clients) quand la colonne est vide.
- **Effets de bord** : pendant l'import (`Core\Shared\BulkOperation`), pas de notification par fiche (un récapitulatif « N fiches vous ont été attribuées » par responsable) et pas d'automatisation, sauf case cochée explicitement. Chaque fiche reste historisée (activitylog).
- **Droits** : `clients.create` / `leads.create` pour importer et voir l'historique du type ; isolation tenant par le scope du modèle `Import`. Fichiers stockés sur le disque privé `storage/app/private/imports/{tenant}/`, supprimés avec l'import (les fiches importées restent).

## Tests

`tests/Feature/CRM/` : import CSV (`ImportsTest` : Windows-1252, correspondance, analyse à blanc, doublons, mise à jour, conversions, automatisations, file d'attente, droits), CRUD + permissions par rôle (Animateur interdit, Commercial sans delete), isolation tenant (lecture/écriture/suppression/export), doublons, contacts, conversion de lead, pipeline par défaut, historisation des étapes, règles `SameTenant`/`TenantMember` inter-tenants.

## UI (Inertia / Vue 3)

`resources/js/pages/crm/` : `clients/Index` (recherche, filtres, création, export), `clients/Show` (fiche, contacts, opportunités, historique), `leads/Index` (création, statuts, conversion), `pipeline/Index` (Kanban par étapes, totaux par colonne, déplacement). Entrées de navigation dans `AppSidebar.vue`.
