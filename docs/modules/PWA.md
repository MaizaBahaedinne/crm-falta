# Module PWA — phase 7 (CDC §15)

Livré le 2026-12-04. Code : `app/Modules/Pwa`, `public/sw.js`, `public/offline.html`,
`public/manifest.json`, `resources/js/lib/pwa/offlineStore.ts`, `resources/js/composables/usePwa.ts`.
Dépendance unidirectionnelle : **Pwa → Events**.

## Fonctionnalités

| Exigence CDC §15 | Mise en œuvre |
|---|---|
| Manifest + icônes | `public/manifest.json` (standalone, fr, raccourcis Événements/Pipeline), icônes 192/512 + maskable dans `public/icons/` |
| Service worker | `public/sw.js`, enregistré en production uniquement (`import.meta.env.PROD`) |
| Cache des ressources statiques | `/build/*`, `/icons/*`, polices : cache-first (fichiers versionnés), cache plafonné à 200 entrées |
| Consultation hors ligne autorisée | Instantané `GET /pwa/offline-data` : événements **confirmés / en préparation / en cours** (50 max) + checklists. Lu par `offline.html` quand une navigation échoue |
| Synchronisation différée | Cases de checklist cochées hors ligne (fiche événement ou page hors ligne), ou dont l'envoi échoue sur un réseau instable → file locale → `POST /pwa/sync` au retour de la connexion, à chaque navigation et toutes les minutes tant qu'il reste des opérations |
| Gestion des conflits | Chaque opération porte un **état cible** + la **version** (`updated_at`) vue hors ligne. Si l'élément a changé côté serveur depuis, et que l'état diffère : `conflict`, le serveur fait foi, l'utilisateur est averti. Rejouer une opération est sans effet (idempotent) |
| Indicateur de connexion | `ConnectionStatus.vue` dans l'en-tête : « Hors ligne », nombre de modifications en attente, bouton de synchronisation |
| Notifications push | Web Push (VAPID) via `laravel-notification-channels/webpush` ; les notifications d'automatisation (`AutomationNotification`) partent aussi en push si VAPID est configuré et l'appareil abonné |
| Installation | Paramètres → **Application** : bouton Installer (Chrome/Edge/Android), consignes iOS, activation des notifications, état du mode hors ligne |

## Sécurité des données (CDC §15 : « ne jamais mettre en cache publiquement des données sensibles »)

- Le service worker **ne met jamais en cache** les pages Inertia, le JSON ni aucune réponse applicative : seulement les fichiers statiques publics.
- L'instantané hors ligne exclut volontairement budgets, devis, factures, client et notes. Il est servi en `Cache-Control: no-store, private`.
- Il est stocké dans le `localStorage` de l'utilisateur et **effacé dès qu'aucun utilisateur n'est connecté** (déconnexion, session expirée) ou au changement d'utilisateur (détecté à chaque navigation Inertia), puis rafraîchi au changement d'agence.
- La **file des modifications en attente survit à l'expiration de session** (un travail hors ligne de plusieurs heures dépasse les 120 min de session) : elle est rattachée à son propriétaire, rejouée à sa reconnexion et détruite si un autre utilisateur se connecte sur l'appareil. Elle ne contient que des identifiants, des libellés de tâches et l'état coché.
- `POST /pwa/sync` revalide tout côté serveur : portée tenant (scope global), permission `events.update` sur l'événement, existence de l'élément. Limité à 100 opérations par appel, 30 appels/minute.
- Abonnements push : endpoint HTTPS obligatoire ; clic sur une notification limité aux URL de l'application.

## Écart assumé par rapport au CDC

Le CDC cite **Workbox**. Le build du projet repose sur `vite-plus` (cœur Vite 8 VoidZero), que `vite-plugin-pwa` ne couvre pas. Le besoin étant restreint (cache statique + repli hors ligne + push), le service worker est écrit à la main sur l'API Cache : aucune dépendance, comportement lisible en ~130 lignes.

## Mise en production

1. `php artisan migrate` (table `push_subscriptions`).
2. Notifications push (optionnel) : `php artisan webpush:vapid` puis vérifier `VAPID_SUBJECT`, `VAPID_PUBLIC_KEY` et `VAPID_PRIVATE_KEY` dans `.env`, puis `php artisan config:cache`. Sans ces clés, le push reste désactivé et l'écran Paramètres l'indique.
3. HTTPS obligatoire (déjà le cas sur crm.faltaagency.com). Le push suppose aussi que les jobs de notification tournent (cron `schedule:run` / worker).
4. Après chaque déploiement modifiant `public/sw.js`, incrémenter `VERSION` dans ce fichier pour purger les anciens caches.

## Limites connues / évolutions

- Seules les cases de checklist sont modifiables hors ligne ; le reste est en consultation (choix volontaire pour limiter les conflits).
- iOS : le push n'est disponible qu'une fois l'application ajoutée à l'écran d'accueil (iOS ≥ 16.4).
- Pas encore de centre de notifications in-app (les notifications sont stockées en base, table `notifications`).

## Tests

`tests/Feature/Pwa/PwaTest.php` (9 tests) : périmètre et absence de données financières, authentification, application idempotente, conflit, isolation tenant + permissions, validation, abonnements push, choix du canal push.
