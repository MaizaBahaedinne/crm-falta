# Module Marketing

> Phase 5a — CDC §11.1 (email marketing). Namespace : `App\Modules\Marketing`. Routes : `/marketing/*` (middleware tenant) + `/unsubscribe/{id}/{token}` (publique).

## Périmètre livré (5a)

| Entité | Table | Détails |
|---|---|---|
| Abonné | `email_subscribers` | Email unique par tenant, lié client/lead/manuel, **token de désinscription** (48 car.), `unsubscribed_at` |
| Modèle | `email_templates` | Nom, sujet, corps HTML, placeholder `{{name}}` |
| Campagne | `campaigns` | Brouillon → programmée → envoi → envoyée/annulée ; compteurs total/envoyés/échecs |
| Destinataire | `campaign_recipients` | pending/sent/failed/skipped, erreur conservée, unique (campagne, abonné) |

**Reporté en 5b** : WhatsApp Business Platform et réseaux sociaux (exigent les identifiants Meta réels — CDC §25 : ne jamais prétendre qu'une intégration fonctionne sans credentials ni tests réels), conversations, suivi d'ouvertures/clics (nécessite un domaine de tracking).

## Fonctionnement

- **Audience** : synchronisation one-clic depuis clients + prospects (emails dédupliqués, minuscules) + ajout manuel. **Un désinscrit n'est jamais réinscrit** par la synchronisation (consentement, CDC §11.1).
- **Envoi asynchrone** : `CampaignService::send()` fige la liste des destinataires (abonnés actifs uniquement) puis dispatch `SendCampaignJob` (TenantAwareJob, chunks de 100, idempotent — seuls les `pending` sont traités, les désinscrits de dernière minute sont `skipped`, les erreurs capturées par destinataire).
- **Programmation** : `campaigns:dispatch-due` (scheduler chaque minute) lance les campagnes `scheduled` échues, chacune dans son contexte tenant.
- **File d'attente sans Redis** : le scheduler exécute `queue:work database --stop-when-empty` chaque minute (décision « simplicité d'abord » du 2026-12-03). **Prérequis serveur : le cron `* * * * * php artisan schedule:run`.** Redis/Horizon restent possibles plus tard sans changer le code.
- **Désinscription** : lien `/unsubscribe/{id}/{token}` dans chaque email (footer automatique), page publique de confirmation, 404 si token invalide.
- **Multi-fournisseurs** : l'envoi passe par le mailer Laravel configuré (`MAIL_MAILER`) — changer de fournisseur = changer la config, pas le code. Pas de mot de passe SMTP en base.

## Permissions

Tout le module exige `marketing.manage` (Responsable marketing, Directeur, Owner, Admin d'agence).

## Tests

`tests/Feature/Marketing/CampaignsTest.php` : sync dédupliquée et re-sync idempotente, envoi aux actifs uniquement avec compteurs, pas de ré-envoi, refus sans audience, désinscription publique (bon/mauvais token), campagnes programmées déclenchées par la commande (time travel), permission + isolation inter-tenants, skipped pour désinscription tardive.
