# Falta Event OS — Plan d'implémentation

> Version 2 — alignée sur `docs/SPECIFICATIONS.md` v1.0 (reçu le 2026-12-03) et son phasage §22.
> Règle du CDC : ne pas développer l'ensemble en une seule opération ; chaque phase est validée avant la suivante.

## Phase 0 — Analyse et préparation ✅ (livrée, en attente de validation)

Livrables : `PROJECT_AUDIT.md`, `ARCHITECTURE.md`, ce plan, `SPECIFICATIONS.md` (enregistré), `.github/copilot-instructions.md`, `.env.example`, stack Docker (MySQL 8.4, Redis 7.4, Mailpit, MinIO), pipeline CI.

**Compatibilités vérifiées sur Packagist le 2026-12-03** : Laravel 13.45 ✅, Inertia-Laravel 3.8 ✅, Fortify 1.44 ✅, Sanctum 4.5 ✅, spatie/permission 8.5 ✅, Horizon 5.52 ✅, activitylog 5.1 ✅, Pest 5.3 ✅, Larastan 3.15 ✅, Ziggy 2.7 ✅, dompdf 3.1 ✅, maatwebsite/excel 4.0 ✅, query-builder 7.3 ✅, medialibrary 11.23 ✅, Scramble 0.13 ✅.

## Phase 1 — Core SaaS (CDC §22) ✅ livrée le 2026-12-03 (commit `5a18ff6`)

État : squelette Laravel 13.45 + kit Vue (Inertia/TS/Tailwind 4/shadcn-vue), multi-tenancy complet (voir `docs/TENANCY.md`), Fortify (2FA/passkeys), spatie teams, espace `/saas`, 66 tests verts, Pint/Larastan 7/vue-tsc OK. **Simplification du 2026-12-03 (demande utilisateur)** : base **MySQL simple** (driver standard, compatible MariaDB CyberPanel) ; **Redis/Horizon retirés** — cache, sessions et queues sur `database` jusqu'à la phase 5. En local : fallback SQLite en place tant que MySQL n'est pas installé (Homebrew à réparer via sudo, voir README).

1. **Services locaux** : `brew install mysql && brew services start mysql` — c'est tout (Redis différé à la phase 5). La stack Docker fournie reste **optionnelle**.
2. `laravel new` → squelette **Laravel 13** + Inertia Vue 3 TypeScript, Tailwind 4, shadcn-vue, Ziggy.
3. Outillage : Pint, Larastan (niveau 6), Pest 5 + plugin arch, Husky facultatif.
4. **Tenancy** (`app/Core/Tenancy`) : Tenant, TenantContext, TenantResolver, TenantMiddleware, TenantService, trait `BelongsToTenant`, `TenantAwareJob`, règle `SameTenant` + migrations `tenants`, `plans`, `tenant_subscriptions`, `tenant_user`.
5. **Auth** : Fortify (login, reset, MFA/2FA pour admins), Sanctum (`/api/v1`).
6. **Sécurité** : spatie/permission (12 rôles du CDC §6 + permissions granulaires), policies de base, activity log.
7. **Super Admin SaaS** : espace `/saas` séparé, gestion tenants/plans/quotas, accès support audité.
8. **Layout UI** : navigation latérale, header + recherche, sélecteur de tenant, mode clair/sombre, i18n fr (socle ar/en RTL-ready).
9. **Tests d'isolation tenant** (prioritaires CDC §20) + tests d'architecture.

**Critères de sortie** : CI verte (pint, larastan, pest matrice PHP 8.3–8.5 sur MySQL), tests d'isolation A/B passants, login + dashboard fonctionnels, seeder système (rôles/permissions/plans) séparé du seeder démo.

## Phases 2 → 9 (ordre imposé par le CDC §22)

| Phase | Périmètre | Packages additionnels (compat. vérifiée avant require) |
|---|---|---|
| 2 — CRM & Sales ✅ **livrée le 2026-12-03** | Clients + contacts + export CSV + doublons, leads + conversion, opportunités, pipeline Kanban 8 étapes, historique activitylog — voir `docs/modules/CRM.md` | (import Excel différé) |
| 3 — Event Management ✅ **3a + 3b livrées le 2026-12-03/04** | Catalogue concepts (préchargé CDC), événements + référence auto, workflow statuts contrôlé, planning liste/calendrier, checklists, équipes, prestataires, ressources + conflits de réservation — voir `docs/modules/EVENTS.md`. **Reste** : médias | `spatie/laravel-medialibrary` (3b) |
| 4 — Finance ✅ **livrée le 2026-12-04** | Devis versionnés + snapshot figé + PDF, factures à préfixe configurable, paiements partiels/soldes, avoirs, dépenses engagées/payées, rentabilité par événement, multi-devises TND/EUR/USD avec taux historisés — voir `docs/modules/FINANCE.md` | `barryvdh/laravel-dompdf` ✅ |
| 5 — Marketing & communication — **5a livrée le 2026-12-04** (email marketing : audience + désinscription publique, modèles, campagnes programmées, envoi asynchrone sur file database via scheduler — voir `docs/modules/MARKETING.md`). **Reste 5b** : WhatsApp Business (exige identifiants Meta), réseaux sociaux, conversations | SDK Meta/WhatsApp selon disponibilité |
| 6 — Automatisation & IA ✅ **livrée le 2026-12-04** | Moteur de workflows (9 déclencheurs, 3 actions, historique/reprises/anti-boucle, scan planifié) + AIProvider interchangeable (Anthropic) + assistant de proposition événementielle ancré catalogue, journalisation/coûts/limites — voir `docs/modules/AUTOMATION_AI.md` | — |
| 7 — PWA ✅ **livrée le 2026-12-04** | Manifest + icônes, service worker (cache statique uniquement, repli hors ligne), consultation hors ligne des événements opérationnels, synchronisation différée des checklists avec détection de conflits, indicateur de connexion, Web Push VAPID sur les notifications d'automatisation, écran Paramètres → Application — voir `docs/modules/PWA.md` | `laravel-notification-channels/webpush` ✅ (SW écrit à la main : `vite-plugin-pwa` incompatible avec vite-plus) |
| 8 — Commercialisation SaaS — **8a livrée le 2026-12-04** (plans + modules + quotas, cycle d'abonnement essai/actif/impayé/résilié avec repli Starter, facturation SaaS FS-AAAA-NNNN + PDF + encaissement, inscription avec création d'agence + liste « Bien démarrer », Super Admin : supervision, agences, plans, factures — voir `docs/modules/SAAS.md`). gestion globale des utilisateurs (8b), centre de notifications et import CSV clients/prospects (`docs/modules/CRM.md`) livrés. **Reste 8b** : accès support audité, journal d'activité plateforme | — |
| 9 — Stabilisation | Audit sécurité, tests de charge, tests séparation tenants, optimisation SQL, monitoring, déploiement | — |

Chaque module respecte les critères d'acceptation du CDC §23 (migrations, modèles, validations, permissions, isolation tenant, UI, tests, documentation) avant d'être déclaré terminé.

---

## 2. Dépendances Composer / npm prévues (phase 1)

**Composer (require)** : `laravel/framework ^13`, `inertiajs/inertia-laravel ^3`, `laravel/fortify ^1.44`, `laravel/sanctum ^4`, `laravel/horizon ^5`, `spatie/laravel-permission ^8`, `spatie/laravel-activitylog ^5`, `tightenco/ziggy ^2`, `dedoc/scramble` (OpenAPI), `league/flysystem-aws-s3-v3 ^3` (S3/MinIO).
**Composer (dev)** : `pestphp/pest ^5` + `pest-plugin-laravel` + `pest-plugin-arch`, `larastan/larastan ^3`, `laravel/pint ^1`, `laravel/telescope` (local), `barryvdh/laravel-debugbar` (local), `fakerphp/faker`.
**npm** : `vue ^3`, `@inertiajs/vue3`, `typescript`, `vue-tsc`, `vite ^7`, `tailwindcss ^4`, `@tailwindcss/vite`, `shadcn-vue` (+ `reka-ui`), `apexcharts` + `vue3-apexcharts`, `vite-plugin-pwa` + `workbox-*`, `ziggy-js`, `axios`.

Contraintes : `"php": "^8.3"` ; matrice CI 8.3 / 8.4 / 8.5 (local = 8.5, cf. risque R3 de l'audit).

---

## 3. Environnements

### Développement (local natif par défaut, Docker optionnel)

- **Par défaut (recommandé ici)** : PHP 8.5 herd-lite existant + MySQL via Homebrew (`127.0.0.1`), `php artisan serve` (:8000) + `npm run dev` (Vite :5173), mail en driver `log`, sessions/cache/queues sur `database`, stockage disque `local`. Fallback SQLite possible tant que MySQL n'est pas installé.
- **Optionnel** : `docker compose up -d` (php-fpm 8.5, nginx :8080, MySQL 8.4, Mailpit) pour un poste sans services natifs. Dans ce cas, remplacer `DB_HOST=127.0.0.1` par `mysql` et `MAIL_HOST` par `mailpit`.
- La CI ne dépend ni de l'un ni de l'autre : GitHub Actions fournit son propre service MySQL.

### Test

- Exécution rapide locale : SQLite en mémoire via `phpunit.xml`, queue/cache `array`/`sync`, stockage `local` fake.
- CI (fidélité) : MySQL 8.4 en service GitHub Actions, base `falta_test`.
- Seeders démo strictement séparés des seeders système (CDC §23) ; jamais de données fictives en production.

### Production — VPS OVH + CyberPanel (décision du 2026-12-03, sans Docker)

Cible : OpenLiteSpeed (CyberPanel), déploiement natif. Points de cadrage à traiter en phase 9 (`docs/DEPLOYMENT.md` dédié) :

- **PHP** : lsphp **8.3 minimum** (vérifier la version lsphp disponible sur le CyberPanel installé) + extensions `pdo_mysql`, `redis`, `intl`, `bcmath`, `gd`, `zip` + OPcache.
- **Base de données — simplifiée le 2026-12-03** : driver **`mysql` standard** ; il fonctionne tel quel avec la base fournie par CyberPanel (MariaDB) comme avec un MySQL dédié — aucune configuration particulière.
- **Redis / Horizon — différés à la phase 5** : d'ici là, sessions/cache/queues sur `database` et un simple worker `php artisan queue:work` (systemd) quand les premiers jobs arriveront ; **scheduler** : cron `* * * * * php artisan schedule:run`.
- **vhost OpenLiteSpeed** : docroot sur `public/`, règles de réécriture Laravel, HTTPS Let's Encrypt via CyberPanel.
- **Stockage S3 (CDC §3)** : OVH Object Storage (S3-compatible) en production ; disque local acceptable au tout début.
- **Déploiement** : GitHub Actions → rsync/SSH vers le VPS (build Vite en CI, `composer install --no-dev`, migrations, cache config/routes), à mettre en place en phase 9.
- `APP_DEBUG=false`, sauvegardes BDD quotidiennes, monitoring, validation fiscale avant mise en production (CDC §9.2).

---

## 4. Pipeline GitHub Actions (`.github/workflows/ci.yml`, livré)

Déclencheurs : `push`/`pull_request` sur `main`. Jobs neutralisés tant que `composer.json` n'existe pas (pas de CI rouge sur le repo documentation).

| Job | Contenu |
|---|---|
| `lint` | Pint `--test` |
| `static-analysis` | Larastan |
| `tests` | Matrice PHP 8.3/8.4/8.5, service MySQL 8.4, Pest |
| `frontend` | Node 22, `npm ci`, `vue-tsc` + `npm run build` (le type-check TS sera ajouté au script build) |

Évolutions : `composer audit`, tests de charge (phase 9), déploiement.

---

## 5. Fichiers créés / à créer

### Créés en phase 0 (aucune suppression, aucun code métier)

- `docs/SPECIFICATIONS.md` (cahier des charges v1.0 enregistré), `docs/PROJECT_AUDIT.md`, `docs/ARCHITECTURE.md`, `docs/IMPLEMENTATION_PLAN.md`
- `.github/copilot-instructions.md` (condensé opérationnel du CDC)
- `.env.example`, `docker-compose.yml`, `docker/php/{Dockerfile,php.ini}`, `docker/nginx/default.conf`
- `.github/workflows/ci.yml`

### À créer en phase 1 (après validation de la phase 0)

Squelette Laravel 13 complet, `phpunit.xml`, `phpstan.neon`, `pint.json`, `tsconfig.json`, `vite.config.ts`, `app/Core/Tenancy/*`, migrations SaaS/auth, seeders système, layout Inertia, `README.md` (installation), `docs/{tenancy,database,security}.md`.
