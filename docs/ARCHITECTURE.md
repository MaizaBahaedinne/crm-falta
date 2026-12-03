# Falta Event OS — Architecture cible

> Version 2 — alignée sur `docs/SPECIFICATIONS.md` v1.0 (reçu le 2026-12-03).
> Statut : **à valider** avant démarrage de la phase 1 (Core SaaS).

## 1. Stack technique (imposée par le cahier des charges, vérifiée disponible)

| Couche | Choix | Version vérifiée (Packagist/npm, 2026-12-03) |
|---|---|---|
| Backend | **Laravel 13** | `laravel/framework` v13.45.0 ✅ |
| PHP | ≥ 8.3 (8.5.0 en local) | ✅ |
| Frontend | **Vue 3 + TypeScript + Inertia.js** | `inertiajs/inertia-laravel` v3.8 ✅ |
| UI | **Tailwind CSS 4 + shadcn-vue** | ✅ |
| Graphiques | **ApexCharts** (vue3-apexcharts) | ✅ |
| BDD | **MySQL standard** (driver `mysql`, compatible avec la base MariaDB de CyberPanel sans changement) | ✅ |
| Cache / Queue / Sessions | **database** (simplicité — décision du 2026-12-03) ; Redis + Horizon seront introduits en phase 5 avec les traitements lourds | ✅ |
| Auth | **Fortify** v1.44 (+ MFA/2FA intégré) | ✅ |
| API | **Sanctum** v4.5, préfixe `/api/v1` | ✅ |
| Permissions | **spatie/laravel-permission** v8.5 | ✅ |
| Tests | **Pest** v5 | ✅ |
| Build / PWA | **Vite 7** + Workbox (`vite-plugin-pwa`) | ✅ Node 22 LTS local |
| Stockage | **S3 compatible** (local en dev, OVH Object Storage en prod) | ✅ |
| Conteneurs / CI | Docker **optionnel en dev** / **GitHub Actions** — production : VPS OVH CyberPanel natif | ✅ |

## 2. Architecture modulaire

Conformément au §4 du cahier des charges : **modules par domaine métier dans `app/`**, namespaces PSR-4 natifs (`App\Core\…`, `App\Modules\…`). Pas de package de modularisation externe (nwidart) : la structure imposée vit dans `app/`, ce qui simplifie l'autoload, l'IDE et Larastan.

### 2.1. Couches

- **`app/Core/`** — socle transverse SaaS, sans logique métier événementielle :
  - `Tenancy/` : `Tenant` (model), `TenantContext`, `TenantResolver`, `TenantMiddleware`, `TenantService`, trait `BelongsToTenant` (global scope + observer), `TenantPolicy`, règle de validation `SameTenant`.
  - `SaaS/` : plans, abonnements, quotas, Super Admin.
  - `Security/` : rôles/permissions (spatie), MFA, accès support audité.
  - `Billing/` : facturation SaaS de la plateforme (≠ module Finance des tenants).
  - `Audit/` : activity log, journalisation.
  - `Shared/` : value objects (Money, Reference), enums, helpers, classes de base (`TenantScopedModel`, `TenantAwareJob`).
- **`app/Modules/{CRM,Sales,Events,Catalog,Operations,Finance,Team,Vendors,Marketing,SocialMedia,WhatsApp,Automation,AI}/`** — un dossier par domaine, chacun contenant selon besoin : `Models/`, `Services/`, `Actions/`, `Events/`, `Listeners/`, `Jobs/`, `Policies/`, `Http/` (Controllers, Requests, Resources), `Data/`.
- **`app/Http/`** — middleware globaux, contrôleurs non rattachés à un module (auth, dashboard).
- Les dossiers ne sont créés **qu'au moment où la phase correspondante démarre** (pas de coquilles vides, cf. §4 du CDC).

### 2.2. Règles de dépendance

```
app/Modules/*  ──► app/Core/*        (autorisé)
app/Modules/A  ──► app/Modules/B     (interdit en direct : contrats ou événements)
app/Core/*     ──► app/Modules/*     (interdit)
```

Verrouillées par des tests d'architecture Pest (`tests/Architecture/`).

## 3. Multi-tenancy (exigence critique, §5 du CDC)

- **Base unique MySQL, isolation logique par `tenant_id`** sur toutes les tables métier.
- Résolution du tenant **côté serveur uniquement**, depuis l'appartenance de l'utilisateur authentifié (`tenant_user`) ; le `tenant_id` entrant du frontend n'est jamais lu. Sélecteur de tenant pour les utilisateurs multi-agences, choix stocké en session et re-vérifié à chaque requête.
- **`BelongsToTenant`** (trait) : global scope `where tenant_id = TenantContext::id()` + auto-remplissage à la création + interdiction de changer de tenant à l'update.
- **Jobs** : classe de base `TenantAwareJob` qui sérialise le tenant courant et restaure `TenantContext` dans `handle()` ; middleware de job qui échoue si le contexte manque.
- **Relations inter-entités** : règle de validation `SameTenant` obligatoire sur toute FK métier (ex. `quote.client_id` doit appartenir au tenant du devis).
- **Routes Super Admin** hors middleware tenant, espace séparé (`/saas`), accès support exceptionnel limité et audité (activity log).
- **Tests d'isolation systématiques** : chaque module livre des tests « tenant A ne voit/modifie pas les données de tenant B », y compris exports, téléchargements et API.

## 4. Arborescence cible

```
crm-falta/
├── app/
│   ├── Core/
│   │   ├── Tenancy/ · SaaS/ · Security/ · Billing/ · Audit/ · Shared/
│   ├── Modules/
│   │   ├── CRM/ · Sales/ · Events/ · Catalog/ · Operations/ · Finance/
│   │   ├── Team/ · Vendors/ · Marketing/ · SocialMedia/ · WhatsApp/
│   │   ├── Automation/ · AI/
│   ├── Http/ (Controllers, Middleware, Requests, Resources)
│   ├── Jobs/ · Events/ · Listeners/ · Notifications/ · Providers/
├── resources/
│   ├── js/
│   │   ├── Components/ (dont ui/ pour shadcn-vue)
│   │   ├── Layouts/ · Pages/ · Composables/ · Types/ · Services/ · Stores/
│   │   └── app.ts · ssr.ts
│   ├── css/ · views/
├── database/ (migrations, seeders système + seeders démo séparés, factories)
├── routes/ (web.php, api.php [/api/v1], saas.php, console.php)
├── tests/ (Feature/, Unit/, Architecture/)
├── docs/ (SPECIFICATIONS.md, architecture, database, api, security, tenancy, modules/)
├── docker/ (php/, nginx/) + docker-compose.yml
├── .github/ (copilot-instructions.md, instructions/, prompts/, workflows/ci.yml)
└── .env.example · composer.json · package.json · vite.config.ts · tsconfig.json
```

## 5. Principes d'implémentation (rappel des règles du CDC §1.1)

1. Contrôleurs fins → FormRequests (validation) → Services/Actions (métier) → Policies (autorisation).
2. Transactions SQL sur toute opération financière ou multi-entités.
3. Jobs (queue `database` pour l'instant, Redis en phase 5) pour tout traitement asynchrone ; Events/Listeners pour les automatisations.
4. Montants en `DECIMAL` (value object `Money`), jamais `FLOAT` ; taux de change historisés.
5. Soft deletes pour les entités archivables ; **jamais de suppression des données financières**.
6. API `/api/v1` : pagination, filtres, réponses JSON homogènes, rate limiting, documentation OpenAPI (Scramble).
7. i18n : fr par défaut, architecture prête pour ar (RTL) et en ; aucune couleur en dur dans les composants (design tokens Tailwind).
8. PWA : manifest + service worker Workbox ; aucune donnée financière/personnelle sensible en cache public ; opérations hors ligne en file validées serveur.
9. Secrets chiffrés (`encrypted` cast / vault), jamais en clair ni dans le code.

## 6. Flux type

```
HTTP → TenantMiddleware (résolution tenant) → Route → FormRequest → Policy
     → Controller → Service/Action (transaction si nécessaire)
     → Modèle TenantScoped → Event de domaine → Listeners / Automation
     → TenantAwareJob (queue) → Mail / WhatsApp / Notification
Inertia ← Resource/DTO typé ← Controller          (pages Vue 3 + TS)
```

## 7. Écarts / précisions par rapport au cahier des charges

| Sujet | Décision | Justification |
|---|---|---|
| Modularisation | Namespaces natifs dans `app/` (pas de nwidart) | Structure imposée par le CDC §4 ; moins de magie, meilleur support IDE/Larastan |
| Tenancy | Implémentation maison légère (pas de stancl/tenancy) | Le CDC impose single-DB + liste précise de classes à créer ; stancl est surdimensionné pour ce mode |
| Doc API | `dedoc/scramble` (OpenAPI auto) | Exigence §18 « Documentation OpenAPI » sans annotation manuelle |
| Tables spatie | `role_has_permissions`/`model_has_roles` au lieu de `role_permissions`/`user_roles` | Conventions du package imposé §3 ; équivalence fonctionnelle documentée dans docs/database.md |
| Docker | Optionnel (dev/CI uniquement), **pas en production** | Décision du 2026-12-03 : déploiement natif sur VPS OVH + CyberPanel (OpenLiteSpeed) ; voir IMPLEMENTATION_PLAN.md §3 |
| Base de données | Driver **`mysql` standard** (CDC §3 : MySQL 8.4) | Décision utilisateur du 2026-12-03 : « une base MySQL simple ». Le driver standard fonctionne à l'identique avec la base MariaDB fournie par CyberPanel — aucun réglage au déploiement |
| Redis / Horizon | **Différés à la phase 5** ; cache/sessions/queues sur `database` d'ici là | Décision utilisateur du 2026-12-03 : simplicité d'abord ; Redis ne devient utile qu'avec les campagnes et traitements de masse (CDC §11-13) |
