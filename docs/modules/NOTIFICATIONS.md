# Notifications internes

Livré le 2026-12-04.
- Socle : `app/Core/Notifications`, sur le canal `database` de Laravel.
- Déclencheurs : `app/Modules/Notifications` (module transverse, dépendance Notifications → modules, comme Automation).
- Front : `NotificationBell.vue`, `HeaderUserMenu.vue`, `pages/notifications/Index.vue`, `pages/settings/Notifications.vue`.

## Interface

- **En-tête, en haut à droite** : la cloche (compteur de non lues), puis le menu utilisateur. Ce menu contient le profil, la sécurité, les préférences de notification, l'apparence, l'application mobile, l'abonnement et la déconnexion.
- **Cloche**
  - Affiche les 8 dernières notifications ; un clic ouvre la cible et marque la notification comme lue. Bouton « Tout marquer comme lu ».
  - Le compteur est partagé par Inertia à chaque navigation, puis rafraîchi toutes les 60 s tant que l'onglet est visible (`GET /notifications/feed`). Pas de websocket : rien à installer côté serveur.
- **Page Notifications** : filtres « non lues » et par catégorie, marquer comme lue, supprimer, pagination.
- **Paramètres → Notifications** : chaque catégorie s'active ou se désactive séparément pour la cloche et pour le push. Le push passe par Web Push (phase 7) et exige les clés VAPID et un appareil abonné.

## Règles

- Une notification appartient à l'**agence où elle est née** (`notifications.tenant_id`) : elle n'apparaît que lorsque cette agence est active. `tenant_id` null désigne une notification plateforme, visible partout.
- L'auteur d'une action n'est **jamais notifié de sa propre action**.
- Sont aussi écartés :
  - les comptes suspendus ;
  - les non-membres de l'agence ;
  - les utilisateurs qui ont désactivé la catégorie.
- Une erreur d'envoi n'interrompt jamais l'action métier : elle est journalisée.
- `GET /notifications/{id}/open` ne redirige que vers un chemin interne, ce qui exclut toute redirection ouverte.

## Déclencheurs

| Catégorie | Événement | Destinataires |
|---|---|---|
| Attributions | Prospect, client ou opportunité attribué ; tâche assignée | La personne attribuée |
| Événements | Affectation à l'équipe d'un événement ; nomination comme chef de projet | La personne concernée |
| Événements | Changement de statut (confirmé, annulé…) | Équipe + chef de projet |
| Événements | Veille de l'événement (tâche planifiée 07:30) | Équipe + chef de projet |
| Finance | Paiement reçu ; devis accepté ; facture passée en retard (07:30, le lendemain de l'échéance) | Membres ayant `finance.view` |
| Marketing | Campagne envoyée (avec nombre d'échecs) | Membres ayant `marketing.manage` |
| Automatisations | Action « notifier » d'une règle | Responsable du sujet |
| Équipe et accès | Ajout à une agence ; changement de rôle (par l'agence ou le Super Admin) | La personne concernée |
| Abonnement | Facture émise, paiement reçu, retard de paiement, essai se terminant à J-3, fin d'essai / d'abonnement | Propriétaires de l'agence |

Pour émettre une notification depuis un module :

```php
app(Notifier::class)->send(
    $users,
    new InAppNotification(NotificationCategory::Events, 'Titre', 'Détail', '/events/12', 'success'),
);
```

## Mise en production

1. `php artisan migrate` ajoute `notifications.tenant_id` et `users.notification_preferences`.
2. Le cron `schedule:run` (déjà requis) lance `notifications:scan` chaque jour à 07:30.
