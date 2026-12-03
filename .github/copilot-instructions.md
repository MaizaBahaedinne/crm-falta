# Falta Event OS — Instructions pour les agents de développement

> Condensé opérationnel du cahier des charges `docs/SPECIFICATIONS.md` (v1.0, référence absolue).
> Lire aussi : `docs/ARCHITECTURE.md`, `docs/IMPLEMENTATION_PLAN.md`.

## Contexte

SaaS multi-tenant de gestion événementielle (ERP/CRM) pour agences événementielles. Premier tenant : Falta Agency (Tunisie). Langue : français (i18n ar/en prévu, RTL). Devise par défaut : TND (+ EUR, USD).

## Stack imposée

Laravel 13 · PHP ≥ 8.3 · Vue 3 + TypeScript + Inertia.js · Tailwind CSS 4 + shadcn-vue · MySQL (driver standard, compatible MariaDB CyberPanel) · Fortify (auth + MFA) · Sanctum (`/api/v1`) · spatie/laravel-permission · Pest · ApexCharts · Vite · PWA (Workbox) · stockage S3 compatible · GitHub Actions. **Redis + Horizon : différés à la phase 5** — d'ici là, sessions/cache/queues sur le driver `database` (décision utilisateur du 2026-12-03, « simple avant tout »).

Ne pas introduire d'autre framework majeur sans justification documentée. Vérifier la compatibilité Laravel 13 de tout package avant `composer require`.

## Architecture

- Modulaire par domaine dans `app/` : `app/Core/{Tenancy,SaaS,Security,Billing,Audit,Shared}` et `app/Modules/{CRM,Sales,Events,Catalog,Operations,Finance,Team,Vendors,Marketing,SocialMedia,WhatsApp,Automation,AI}`.
- Dépendances : Modules → Core autorisé ; Module → Module interdit en direct (contrats ou événements) ; Core → Modules interdit. Verrouillé par des tests `arch()` dans `tests/Architecture/`.
- Contrôleurs fins : FormRequest (validation) → Policy (autorisation) → Service/Action (métier) → Jobs/Events pour l'asynchrone.
- Ne pas créer de dossiers vides : un dossier naît avec la phase qui l'utilise.

## Multi-tenancy — règle n°1, non négociable

- Base MySQL unique, isolation logique par `tenant_id` sur toute table métier.
- Tenant résolu **côté serveur** depuis l'appartenance authentifiée (`tenant_user`). Ne **jamais** lire un `tenant_id` envoyé par le frontend.
- Tout modèle métier utilise le trait `BelongsToTenant` (global scope + auto-fill + tenant immuable).
- Tout job étend `TenantAwareJob` (le contexte tenant est sérialisé et restauré à l'exécution).
- Toute FK entre entités métier est validée par la règle `SameTenant`.
- Chaque fonctionnalité livre des tests prouvant que le tenant A ne peut ni lire ni modifier les données du tenant B (y compris exports, téléchargements, API, notifications).

## Règles de développement (CDC §1.1, résumé)

1. Analyser le repo avant toute modification ; ne jamais écraser/supprimer du code sans justification.
2. SOLID, conventions Laravel.
3. Transactions SQL pour les opérations financières et multi-entités.
4. Montants en `DECIMAL`, jamais `FLOAT` ; historiser les taux de change.
5. Soft deletes pour l'archivage ; ne jamais supprimer de données financières.
6. Secrets chiffrés, jamais en clair dans le code ou la BDD.
7. Ne jamais désactiver une protection de sécurité pour « faciliter le dev ».
8. Aucune fonctionnalité n'est terminée sans tests Pest (unitaires, fonctionnels, permissions, multi-tenant, API).
9. Documenter API (OpenAPI) et règles métier dans `docs/`.
10. Travailler par phases (CDC §22) avec validation de chaque étape ; ne pas développer plusieurs modules d'un coup.
11. Seeders de démonstration séparés des seeders système ; jamais de données fictives en production.
12. Ne pas prétendre qu'une intégration (WhatsApp, Meta, IA…) fonctionne sans identifiants et tests réels ; ne pas inventer de résultats de tests.
13. En cas d'ambiguïté métier importante, poser la question avant d'implémenter une règle irréversible.

## Interdits absolus

- Contourner le scoping tenant ou les permissions.
- `tenant_id` fourni par le client HTTP.
- `FLOAT` pour de l'argent.
- Taux fiscaux codés en dur.
- Scraping / automatisation non autorisée des réseaux sociaux.
- Cache public de données financières ou personnelles sensibles (PWA).
- L'IA ne valide jamais un devis, ne paie jamais, ne modifie jamais une facture émise, n'envoie jamais de communication commerciale sans autorisation.

## Qualité et CI

- `vendor/bin/pint --test`, `vendor/bin/phpstan analyse`, `vendor/bin/pest` et `vue-tsc` doivent être verts avant tout commit.
- CI GitHub Actions : lint + analyse statique + tests (matrice PHP 8.3/8.4/8.5, MySQL 8.4) + build front à chaque PR.
