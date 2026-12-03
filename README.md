# Falta Event OS

SaaS multi-tenant de gestion événementielle — Laravel 13 · Inertia · Vue 3 · TypeScript · Tailwind 4.

Documents de référence : [docs/SPECIFICATIONS.md](docs/SPECIFICATIONS.md) (cahier des charges), [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md), [docs/IMPLEMENTATION_PLAN.md](docs/IMPLEMENTATION_PLAN.md), [docs/TENANCY.md](docs/TENANCY.md).

## Prérequis

- PHP ≥ 8.3 (extensions : pdo_mysql, redis, intl, bcmath, gd, zip)
- Composer 2, Node.js 22 LTS
- MariaDB ≥ 10.11 et Redis 7 (cibles) — fallback SQLite/database possible en dépannage local

## Installation (développement)

```bash
git clone https://github.com/MaizaBahaedinne/crm-falta.git && cd crm-falta
composer install
npm install && npm run build        # ou npm run dev en continu
cp .env.example .env                # MariaDB/Redis sur 127.0.0.1 par défaut
php artisan key:generate
php artisan migrate --seed          # SystemSeeder + DemoSeeder (hors production)
php artisan serve
```

Comptes de démo (DemoSeeder, jamais exécuté en production) :
- Super Admin SaaS : `admin@falta.local` / `password` → espace `/saas`
- Propriétaire Falta Agency : `owner@falta.local` / `password` → `/dashboard`

### macOS — installer MariaDB et Redis via Homebrew

Si Homebrew affiche des erreurs de permissions sur `/usr/local` (dossiers appartenant à root), réparer d'abord :

```bash
sudo chown -R "$USER" /usr/local/Homebrew /usr/local/var/homebrew /usr/local/etc/bash_completion.d \
  /usr/local/lib/pkgconfig /usr/local/share /usr/local/var/log
chmod u+w /usr/local/Homebrew /usr/local/var/homebrew
brew install mariadb redis
brew services start mariadb && brew services start redis
mariadb -u root -e "CREATE DATABASE falta; CREATE USER 'falta'@'localhost' IDENTIFIED BY 'secret'; GRANT ALL ON falta.* TO 'falta'@'localhost';"
```

À défaut, le `.env` peut temporairement pointer sur SQLite (`DB_CONNECTION=sqlite`) avec `SESSION_DRIVER=database`, `CACHE_STORE=database`, `QUEUE_CONNECTION=database`.

### Docker (optionnel)

`docker compose up -d` fournit MariaDB, Redis, Mailpit, MinIO, nginx et un worker Horizon (voir `docker-compose.yml`). Remplacer alors les hôtes `127.0.0.1` du `.env` par les noms de services.

## Qualité

```bash
vendor/bin/pint            # style de code
vendor/bin/phpstan analyse # analyse statique (niveau 7)
vendor/bin/pest            # tests (dont isolation multi-tenant)
npm run types:check        # vue-tsc
```

La CI (`.github/workflows/ci.yml`) exécute lint + analyse statique + tests (PHP 8.3/8.4/8.5, MariaDB + Redis) + build front sur chaque push/PR vers `main`.

## Production

Cible : VPS OVH + CyberPanel (OpenLiteSpeed), MariaDB, Redis, déploiement sans Docker — cadrage dans `docs/IMPLEMENTATION_PLAN.md` §3 (un `docs/DEPLOYMENT.md` détaillé sera produit en phase 9).
