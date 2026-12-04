# Commercialisation SaaS — phase 8a (CDC §21 et §22)

Livré le 2026-12-04. Code : `app/Core/SaaS` (Core : aucune dépendance vers `App\Modules`),
`config/saas.php`, `routes/saas.php`, `resources/js/pages/{subscription,onboarding,saas}`.
Les modules **s'enregistrent** auprès du Core (compteurs d'usage, middleware `feature:`). Le Core ne les connaît pas.

## Plans, modules et quotas

| Plan (SystemSeeder) | Prix HT/mois | Essai | Modules | Utilisateurs | Événements/mois | IA/jour | Emails/mois |
|---|---|---|---|---|---|---|---|
| Starter | Gratuit | — | Finance | 3 | 5 | 0 | 0 |
| Pro | 99 TND | 14 j | Tous | 15 | 50 | 20 | 5 000 |
| Enterprise | 299 TND | — | Tous | Illimité | Illimité | 100 | 50 000 |

Les plans sont modifiables dans **Super Admin → Plans**. Un changement de prix ne s'applique qu'aux nouvelles souscriptions, car le prix est figé sur l'abonnement.

- **Modules** (`Feature`) : `finance`, `marketing`, `automation`, `ai`. Le socle (CRM, événements, catalogue, prestataires, ressources, équipe) est toujours inclus.
  - Les routes d'un module absent redirigent vers le tableau de bord avec un avertissement.
  - Ces modules disparaissent aussi de la navigation.
  - Les automatisations ne se déclenchent plus et la rentabilité d'un événement est masquée sans Finance.
- **Quotas** (`Quota`) : utilisateurs, événements créés par mois, requêtes IA par jour, emails marketing par mois.
  - Ils sont vérifiés par `Entitlements::ensureAvailable()` dans les contrôleurs et services concernés.
  - En cas de dépassement, `QuotaExceededException` produit un toast d'erreur (Inertia) ou une réponse 403 (JSON).
  - Le compteur d'emails est vérifié **avant** l'envoi d'une campagne, sur la totalité de l'audience.
- **Agence sans abonnement** (historique, Falta elle-même) : accès complet sans quota, sauf l'IA, limitée à `saas.default_ai_requests_per_day` (20).

## Cycle de vie d'un abonnement

```
inscription ──► trialing (plan Pro, 14 j)
   │  confirmation / choix d'un plan payant ──► active (facture du 1er mois émise)
   │  fin d'essai sans choix ─────────────────► repli Starter (pas de facturation automatique)
active ──► renouvellement mensuel (saas:billing, 06:00) ──► nouvelle facture
   │  facture échue non payée ──► past_due (bandeau d'alerte côté agence)
   │  encaissement Super Admin ──► active
   │  résiliation ──► fin de période ──► repli Starter
```

- Le changement de plan est **immédiat et sans prorata**. Un passage vers un plan payant émet la facture du mois.
- Une **rétrogradation est refusée** si l'agence compte plus d'utilisateurs actifs que la limite du nouveau plan.
- Toutes les actions (souscription, changement, prolongation d'essai, résiliation, encaissement, annulation de facture, statut d'agence) sont journalisées dans `activity_log` (log `saas`).

## Facturation de la plateforme

- Numérotation `FS-AAAA-NNNN`, unique et continue par année.
- Calculs en bcmath, 3 décimales : HT + TVA (`SAAS_TAX_RATE`, 19 %) + timbre fiscal (`SAAS_STAMP_DUTY`, 1,000 TND). Exemple : 99,000 + 18,810 + 1,000 = **118,810 TND TTC**.
- Échéance à `SAAS_PAYMENT_TERMS_DAYS` jours (15).
- Règlement hors ligne (virement, chèque…), saisi par le Super Admin (**Encaisser**). Une facture émise peut être annulée, jamais supprimée.
- PDF téléchargeable côté agence (Abonnement) et côté Super Admin.

## Onboarding

- **Inscription en libre-service** : le nom d'agence est obligatoire. L'utilisateur et l'agence sont créés dans une même transaction, l'utilisateur devient propriétaire et l'agence démarre l'essai du plan `SAAS_SIGNUP_PLAN`.
- Un utilisateur connecté **sans agence** est redirigé vers « Créer mon agence » au lieu de recevoir une erreur 403.
- Le tableau de bord affiche une liste « Bien démarrer » (profil agence, premier client, premier événement, inviter l'équipe), masquable.

## Super Admin (§21)

| Écran | Contenu |
|---|---|
| Plateforme SaaS | MRR HT, agences actives / en essai, impayés, encaissé du mois, essais se terminant sous 7 jours, consommation IA sur 30 jours, **état de la plateforme** (planificateur, file de jobs, jobs en échec, mail, Anthropic, VAPID, Meta) |
| Agences | Liste avec plan et statut. Fiche agence : changer de plan, prolonger l'essai, résilier, suspendre/réactiver, factures |
| Plans | Création et modification (prix, essai, modules, quotas, ordre, retrait de la vente) |
| Factures SaaS | Filtre par statut, encaissement, annulation, PDF |

| Utilisateurs (8b) | Tous les comptes : recherche, filtres (actifs, suspendus, Super Admins, email non vérifié, sans agence), agences et rôle dans chacune, 2FA, dernière connexion. Création d'un compte (avec agence et rôle, mot de passe ou lien envoyé par email) |
| Fiche utilisateur (8b) | Suspendre / réactiver, envoyer un lien de réinitialisation, marquer l'email vérifié, désactiver la 2FA, déconnecter partout, nommer / retirer Super Admin, ajouter à une agence, changer de rôle, retirer d'une agence, journal des actions |

Les membres d'une agence suspendue reçoivent une erreur 403.

### Comptes suspendus

- La suspension vaut pour **toutes les agences** du compte. Elle ferme ses sessions en base et invalide le cookie « se souvenir de moi ».
- La connexion est refusée avec un message explicite (`Fortify::authenticateUsing`).
- Une session encore ouverte est coupée à la requête suivante par le middleware `EnsureAccountIsActive`, quel que soit le mode de connexion (mot de passe, passkey).
- Garde-fous :
  - un Super Admin n'agit jamais sur ses propres accès ;
  - la plateforme conserve toujours au moins un Super Admin actif ;
  - le propriétaire d'une agence n'en est pas retiré ;
  - les ajouts à une agence respectent le quota d'utilisateurs de son plan.
- Toutes les actions sont tracées dans le journal `saas`.

**Reste à faire (8b)** : accès support audité à une agence, visualiseur du journal d'activité de la plateforme.

## Mise en production

1. `php artisan migrate` (colonnes de `plans` et `tenant_subscriptions`, table `saas_invoices`, colonnes de suspension et de dernière connexion sur `users`).
2. `php artisan db:seed --class=SystemSeeder --force` : crée ou complète les plans Starter, Pro et Enterprise sans écraser un plan déjà configuré.
3. Renseigner dans `.env` : `SAAS_SELLER_NAME`, `SAAS_SELLER_TAX_ID` (matricule fiscal), `SAAS_SELLER_ADDRESS`, `SAAS_SELLER_EMAIL` et `SAAS_SELLER_BANK` (RIB affiché sur les factures), puis `php artisan config:cache`.
4. Le cron `* * * * * php artisan schedule:run` (déjà requis) lance `saas:billing` chaque jour à 06:00 et met à jour le témoin du planificateur affiché dans la supervision.
5. **À valider avec le comptable** : taux de TVA (19 %), timbre fiscal (1,000 TND), mentions légales de la facture.
