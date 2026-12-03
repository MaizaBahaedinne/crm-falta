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
- **Export CSV** : flux natif (`ClientsExportController`), séparateur `;`, BOM UTF-8, scope tenant garanti. Import Excel : différé (sera ajouté avec `maatwebsite/excel` quand le besoin réel arrivera).
- **Permissions** : `clients.*`, `leads.*` (+`leads.convert`), `opportunities.*` (+`opportunities.move`) — voir `DefaultRoles`. Après ajout de permissions : `php artisan db:seed --class=SystemSeeder` puis `php artisan tenants:sync-roles`.

## Tests

`tests/Feature/CRM/` : CRUD + permissions par rôle (Animateur interdit, Commercial sans delete), isolation tenant (lecture/écriture/suppression/export), doublons, contacts, conversion de lead, pipeline par défaut, historisation des étapes, règles `SameTenant`/`TenantMember` inter-tenants.

## UI (Inertia / Vue 3)

`resources/js/pages/crm/` : `clients/Index` (recherche, filtres, création, export), `clients/Show` (fiche, contacts, opportunités, historique), `leads/Index` (création, statuts, conversion), `pipeline/Index` (Kanban par étapes, totaux par colonne, déplacement). Entrées de navigation dans `AppSidebar.vue`.
