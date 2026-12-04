# Multi-tenancy — Guide technique

> Implémente le CDC §5 (exigence critique). Base MySQL/MariaDB unique, isolation logique par `tenant_id`.

## Composants (`app/Core/Tenancy`)

| Composant | Rôle |
|---|---|
| `Models\Tenant` | Agence (statut `active`/`suspended`, settings JSON, soft delete) |
| `TenantContext` (singleton) | Détient le tenant courant de la requête/du job ; `runFor()` pour exécuter du code dans un contexte donné |
| `TenantResolver` | Résout le tenant **côté serveur** depuis `tenant_user` ; honore le choix en session seulement s'il correspond à une appartenance réelle |
| `Http\Middleware\IdentifyTenant` (alias `tenant`) | Toute route métier ; 403 si aucune agence active ; scope aussi les permissions spatie (`setPermissionsTeamId`) |
| `Concerns\BelongsToTenant` | Trait des modèles métier : scope global + auto-remplissage de `tenant_id` + tenant immuable |
| `Rules\SameTenant` | Validation d'une FK : l'entité référencée doit appartenir au tenant courant |
| `App\Core\Shared\Jobs\TenantAwareJob` | Base des jobs : capture le tenant au dispatch, restaure contexte + team id spatie à l'exécution |
| `TenantService` | Provisionnement : tenant + owner + rôles/permissions par défaut |
| `Policies\TenantPolicy` | Gestion des paramètres d'agence (owner ou `settings.manage`) |

## Règles d'usage (obligatoires pour tout nouveau module)

1. **Tout modèle métier** utilise `BelongsToTenant` et sa table a une colonne `tenant_id` indexée.
2. **Toute route métier** passe par le middleware `tenant` ; l'espace `/saas` n'y passe jamais.
3. **Jamais** lire un `tenant_id` envoyé par le client HTTP.
4. **Toute FK métier** est validée avec `new SameTenant(Model::class)` dans la FormRequest.
5. **Tout job** étend `TenantAwareJob` (constructeur sans contexte ⇒ exception).
6. **Chaque module** livre des tests « tenant A ne voit/modifie pas tenant B » (modèle : `tests/Feature/Tenancy/TenantIsolationTest.php`).

## Permissions (spatie, mode teams)

- `config/permission.php` : `teams = true`, `team_foreign_key = tenant_id`.
- Les **permissions** sont globales (liste : `App\Core\Security\DefaultRoles::PERMISSIONS`).
- Les **rôles** sont créés **par tenant** (11 rôles d'agence, cf. `DefaultRoles::map()`), à l'exception du Super Admin SaaS : flag `users.is_super_admin` + gate `access-saas` — **sans** accès métier implicite (CDC §21, testé).

## Pièges connus

- Le scope global ne s'applique **que si un contexte existe** : en console/sans contexte, les requêtes sont non filtrées — réservé aux opérations plateforme ; utiliser `TenantContext::runFor()` pour tout traitement métier.
- **Ordre des middlewares (corrigé le 2026-12-04)** : `IdentifyTenant` est placé avant `SubstituteBindings` dans la liste de priorité (`bootstrap/app.php`). Sans cela, un modèle d'URL (`/crm/clients/{client}`) était résolu **avant** que le contexte n'existe, donc sans scope : un utilisateur pouvait ouvrir l'id d'une autre agence. Test de régression : `tests/Feature/Tenancy/RouteBindingIsolationTest.php`.
- **Tests** : `Tests\TestCase::call()` vide le `TenantContext` avant chaque requête HTTP (comme en production) et restaure ensuite le contexte de préparation. Un test d'isolation ne peut donc plus passer grâce à un contexte resté en mémoire.
- Après un changement de tenant dans un même process (tests, workers), penser à `PermissionRegistrar::setPermissionsTeamId()` (fait automatiquement par le middleware et `TenantAwareJob`).
