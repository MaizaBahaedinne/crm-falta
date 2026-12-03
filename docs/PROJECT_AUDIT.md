# Falta Event OS — Audit du projet

> Date : 2026-12-03
> Auteur : Audit technique initial (étape 0 — aucune fonctionnalité métier développée)

## 1. État du repository

| Élément | État |
|---|---|
| Branche courante | `main` (aucun commit) |
| Remote | `https://github.com/MaizaBahaedinne/crm-falta.git` (vide) |
| Code source | **Aucun** — le repository ne contenait que `.git` |
| `docs/SPECIFICATIONS.md` | Absent lors de l'audit initial → **fourni le 2026-12-03** (CDC v1.0) et enregistré ✅ |
| `.github/copilot-instructions.md` | Absent → **créé** (condensé opérationnel du CDC) ✅ |

**Conclusion** : il s'agit d'un démarrage de projet from scratch, pas d'une reprise de code existant. Il n'y a donc aucune fonctionnalité existante à préserver et aucun fichier à supprimer.

> ✅ **Mise à jour 2026-12-03** : le cahier des charges « Falta Event OS » v1.0 (SaaS multi-tenant événementiel, Laravel 13 / Vue 3 TS / Inertia) a été fourni et enregistré dans `docs/SPECIFICATIONS.md`. `ARCHITECTURE.md` et `IMPLEMENTATION_PLAN.md` ont été réalignés dessus — le risque R1 est levé.

## 2. Environnement machine (macOS)

| Outil | Version détectée | Verdict |
|---|---|---|
| macOS | 12.7.6 (Monterey) | ⚠️ ancien — voir risques |
| PHP | 8.5.0 (herd-lite / php.new, NTS) | ✅ très récent |
| Composer | 2.8.12 | ✅ |
| Node.js | v22.16.0 (LTS) | ✅ compatible Vite 7 |
| npm | 10.9.2 | ✅ |
| Laravel Installer | 5.32.0 | ✅ |
| Git | 2.33.0 (2021) | ⚠️ fonctionnel mais daté |
| Homebrew | 5.1.4 | ✅ |
| MySQL | **non installé** | ❌ à installer |
| Redis | **non installé** | ❌ à installer |
| Docker | **non installé** | ❌ voir risques |
| yarn / pnpm | non installés | ℹ️ npm suffit |

### Extensions PHP vérifiées (php -m)

Toutes les extensions requises par Laravel 12 et par le projet sont présentes :
`pdo_mysql`, `mysqli`, `redis` (phpredis ✅), `pdo_sqlite`, `sqlite3`, `mbstring`, `openssl`, `curl`, `xml`, `dom`, `zip`, `gd`, `intl`, `bcmath`, `fileinfo`, `tokenizer`, `ctype`, `json`, `exif`, `sodium`, `pcntl`, `Zend OPcache`.

- `php.ini` chargé : `/Users/mac/.config/herd-lite/bin/php.ini`
- `pcntl` présent → Laravel Horizon utilisable en local.
- `pdo_sqlite` présent → tests rapides sur SQLite en mémoire possibles.

## 3. Configuration MySQL et Redis

- **MySQL** : aucun binaire (`mysql`, `mysqld`, `mysqladmin`) détecté, aucune formule Homebrew installée. Aucune configuration existante à auditer.
- **Redis** : aucun binaire (`redis-server`, `redis-cli`) détecté. L'extension PHP `redis` (phpredis) est en revanche déjà compilée, donc côté PHP rien à faire.

→ Les deux services doivent être provisionnés. Deux options documentées dans `IMPLEMENTATION_PLAN.md` §3 :
1. **Docker** (recommandé pour l'homogénéité dev/CI/prod) — nécessite d'installer Colima ou Docker Desktop (contrainte macOS 12, voir risques).
2. **Homebrew natif** (`mysql@8.4`, `redis`) — plus simple immédiatement, mais Monterey n'est plus une plateforme supportée par Homebrew (builds depuis les sources possibles, plus lents).

## 4. Incompatibilités et risques identifiés

| # | Risque | Gravité | Mitigation |
|---|---|---|---|
| R1 | ~~Spécifications absentes~~ — **levé le 2026-12-03** : CDC v1.0 fourni et enregistré dans `docs/SPECIFICATIONS.md` | ✅ Résolu | Livrables réalignés sur le CDC |
| R2 | **macOS 12 Monterey** : Docker Desktop récent exige macOS 13+ ; Homebrew ne supporte plus officiellement Monterey | 🟡 Réduit | Docker rendu **optionnel** (décision 2026-12-03 : production = VPS OVH CyberPanel natif, pas de Docker en prod) ; dev local via MySQL/Redis Homebrew |
| R2b | ~~CyberPanel installe MariaDB vs MySQL 8.4 du CDC~~ — **tranché le 2026-12-03 : option MariaDB retenue** (écart au CDC §3 assumé et documenté) | ✅ Résolu | Driver Laravel `mariadb` ; dev/CI/Docker alignés sur MariaDB ; vérifier que le VPS fournit MariaDB ≥ 10.11 LTS (minimum driver : 10.10) |
| R3 | **PHP 8.5.0 très récent** (GA nov. 2025) : Laravel 12 le supporte, mais certains packages tiers (ex. `maatwebsite/excel`, générateurs PDF) peuvent ne pas encore déclarer la compatibilité | 🟠 Moyen | `composer.json` avec `"php": "^8.3"` ; matrice CI 8.3 / 8.4 / 8.5 ; image Docker alignée sur 8.5 pour éviter les écarts local/conteneur ; vérifier chaque package au moment du `composer require` |
| R4 | **Pas de MySQL/Redis locaux** : impossible de lancer l'application aujourd'hui | 🟠 Moyen | Provisionnement en phase 1 du plan (Docker ou brew) ; tests unitaires sur SQLite en mémoire en attendant |
| R5 | Git 2.33 (2021) : fonctionnel, mais privé de correctifs de sécurité récents | 🟡 Faible | `brew upgrade git` quand possible |
| R6 | Machine Intel + Homebrew en `/usr/local` : temps de compilation plus longs pour les formules non supportées | 🟡 Faible | Privilégier les bottles disponibles ou Docker |
| R7 | Serveur MCP GitHub non connecté dans cet environnement (erreur d'endpoint) | 🟡 Faible | Utiliser `gh` CLI ou corriger la config MCP si besoin d'automatisation GitHub |

## 5. Verdict de compatibilité de la stack cible (imposée par le CDC §3)

Versions vérifiées sur Packagist le 2026-12-03 :

| Brique | Version cible | Compatible avec l'environnement ? |
|---|---|---|
| Laravel | **13.x** (v13.45.0 publiée) | ✅ PHP ≥ 8.3 requis ; 8.5 local OK |
| Inertia.js + Vue 3 + TypeScript | inertia-laravel 3.8 | ✅ |
| Fortify / Sanctum | 1.44 / 4.5 | ✅ |
| spatie/laravel-permission | 8.5 | ✅ |
| Horizon | 5.52 | ✅ (pcntl + phpredis présents) |
| BDD | **MariaDB ≥ 10.11** (décision 2026-12-03, écart CDC documenté) | ✅ (brew / VPS CyberPanel) |
| Redis | 7.4 | ✅ |
| Vite / Tailwind | 7.x / 4.x | ✅ Node 22 LTS ≥ 22.12 |
| Pest / Larastan | 5.x / 3.x | ✅ |
| S3 (MinIO en dev) | — | ✅ (service Docker fourni) |

## 6. Fichiers livrés par cette étape

- `docs/SPECIFICATIONS.md` — cahier des charges v1.0 enregistré
- `docs/PROJECT_AUDIT.md` (ce document)
- `docs/ARCHITECTURE.md` — architecture modulaire multi-tenant alignée sur le CDC
- `docs/IMPLEMENTATION_PLAN.md` — plan phasé (phases 0–9 du CDC), packages vérifiés
- `.github/copilot-instructions.md` — condensé opérationnel du CDC
- `.env.example` — configuration alignée sur la stack Docker (MySQL, Redis, Mailpit, MinIO/S3)
- `docker-compose.yml` + `docker/` — stack de développement complète
- `.github/workflows/ci.yml` — pipeline CI (s'active automatiquement dès que `composer.json` existera)

Aucun fichier existant n'a été modifié ni supprimé (le repository était vide).
