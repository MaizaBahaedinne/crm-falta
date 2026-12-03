# FALTA EVENT OS

## Cahier des charges fonctionnel et technique — Spécification pour GitHub Copilot
**Version :** 1.0
**Projet :** Falta Event OS
**Éditeur initial :** Falta Agency
**Type :** SaaS multi-tenant de gestion événementielle
**Pays de lancement :** Tunisie
**Langue principale :** Français
**Devise principale :** TND
**Statut :** Spécification de référence pour le développement

---

# 1. INSTRUCTIONS GÉNÉRALES À GITHUB COPILOT
Tu interviens en tant que développeur Full Stack Senior, Software Architect et spécialiste Laravel SaaS.

Ta mission est de concevoir et développer une plateforme SaaS professionnelle appelée **Falta Event OS**.

Tu dois respecter intégralement ce cahier des charges.

## 1.1. Règles de développement

1. Analyser le repository existant avant toute modification.
2. Ne jamais écraser ou supprimer du code existant sans justification.
3. Respecter les conventions Laravel et les principes SOLID.
4. Utiliser une architecture modulaire et évolutive.
5. Séparer clairement les responsabilités métier.
6. Éviter les contrôleurs contenant de la logique métier complexe.
7. Utiliser Form Requests pour les validations.
8. Utiliser Policies et Gates pour les autorisations.
9. Utiliser des Services ou Actions pour les opérations métier.
10. Utiliser les Jobs pour les traitements asynchrones.
11. Utiliser les Events et Listeners pour les automatisations.
12. Utiliser des transactions SQL pour les opérations financières et les opérations multi-entités.
13. Écrire des tests automatisés pour chaque fonctionnalité.
14. Ne jamais exposer de secrets dans le code source.
15. Ne jamais désactiver les protections de sécurité pour faciliter le développement.
16. Documenter les API et les règles métier.
17. Ne jamais considérer une fonctionnalité comme terminée sans tests.
**Règle essentielle :** ne pas développer l'ensemble du système en une seule opération. Travailler par modules et phases, avec validation de chaque étape.

---

# 2. PRÉSENTATION DU PROJET
Falta Agency est une agence événementielle tunisienne spécialisée dans l'organisation de :

- Team Building.
- Olympiades.
- Escape Games.
- Aventures immersives.
- Ateliers créatifs.
- Carthago Games.
- Build & Race.
- Pirates des Caraïbes.
- Ateliers végétaux.
- Séminaires.
- Conférences.
- Soirées et événements d'entreprise.
L'agence intervient notamment à La Soukra, Sfax et Sousse.

Ses événements peuvent accueillir de 20 à plus de 800 participants.

L'entreprise souhaite disposer d'une plateforme centralisée permettant de gérer l'intégralité de son activité.

## 2.1. Vision produit
Falta Event OS doit devenir un ERP/CRM spécialisé dans le secteur événementiel et commercialisable sous forme de SaaS à d'autres agences.

Deux niveaux d'utilisation sont obligatoires :

**Tenant Falta Agency :**

- Configuration de l'agence.
- Gestion de ses collaborateurs.
- Gestion de ses clients.
- Gestion de ses événements.
- Gestion financière.
- Gestion marketing.
**Plateforme SaaS :**

- Gestion des agences clientes.
- Gestion des abonnements.
- Gestion des plans.
- Gestion des quotas.
- Administration globale.
- Supervision technique.

---

# 3. STACK TECHNOLOGIQUE OBLIGATOIRE
Utiliser les technologies suivantes :

Composant | Technologie

Backend | Laravel 13

PHP | 8.3 minimum

Frontend | Vue 3

Langage frontend | TypeScript

Architecture frontend | Inertia.js

CSS | Tailwind CSS

Composants UI | shadcn-vue

Base de données | MySQL 8.4

Cache | Redis

Queue | Laravel Horizon

Authentification | Laravel Fortify

API | Laravel Sanctum

Permissions | Spatie Laravel Permission

Tests | Pest

Graphiques | ApexCharts

Build | Vite

PWA | Service Worker + Workbox

Stockage | S3 compatible

Conteneurisation | Docker

CI/CD | GitHub Actions
Ne pas introduire d'autres frameworks majeurs sans justification technique documentée.

Vérifier la compatibilité des versions des packages avec Laravel 13 avant installation.

---

# 4. ARCHITECTURE LOGICIELLE
Utiliser une architecture modulaire par domaine métier.

Structure cible :

```
app/
├── Core/
│   ├── Tenancy/
│   ├── SaaS/
│   ├── Security/
│   ├── Billing/
│   ├── Audit/
│   └── Shared/
│
├── Modules/
│   ├── CRM/
│   ├── Sales/
│   ├── Events/
│   ├── Catalog/
│   ├── Operations/
│   ├── Finance/
│   ├── Team/
│   ├── Vendors/
│   ├── Marketing/
│   ├── SocialMedia/
│   ├── WhatsApp/
│   ├── Automation/
│   └── AI/
│
├── Http/
│   ├── Controllers/
│   ├── Middleware/
│   ├── Requests/
│   └── Resources/
│
├── Jobs/
├── Events/
├── Listeners/
├── Notifications/
└── Providers/

resources/
├── js/
│   ├── Components/
│   ├── Layouts/
│   ├── Pages/
│   ├── Composables/
│   ├── Types/
│   ├── Services/
│   └── Stores/
│
├── css/
└── views/

database/
├── migrations/
├── seeders/
└── factories/

routes/
├── web.php
├── api.php
└── console.php

tests/
├── Feature/
├── Unit/
└── Architecture/

docs/
├── architecture.md
├── database.md
├── api.md
├── security.md
├── tenancy.md
└── modules/

.github/
├── copilot-instructions.md
├── instructions/
└── prompts/
```
Cette structure constitue une cible logique. Adapter les namespaces et l'organisation aux conventions Laravel sans créer inutilement des couches ou des dossiers vides.

---

# 5. MULTI-TENANCY — EXIGENCE CRITIQUE
La plateforme doit fonctionner en mode SaaS multi-tenant.

## 5.1. Architecture retenue
Utiliser une base de données MySQL partagée avec isolation logique par `tenant_id`.

Chaque agence constitue un tenant indépendant.

Exemple :

- Tenant 1 : Falta Agency.
- Tenant 2 : Agency B.
- Tenant 3 : Agency C.
Chaque tenant possède ses propres :

- Utilisateurs et collaborateurs.
- Clients.
- Contacts.
- Prospects.
- Opportunités.
- Événements.
- Prestataires.
- Ressources.
- Devis.
- Factures.
- Dépenses.
- Campagnes.
- Conversations.
- Paramètres.

## 5.2. Implémentation
Créer :

- Tenant Model.
- TenantService.
- TenantResolver.
- TenantMiddleware.
- TenantContext.
- TenantScoped Model.
- TenantObserver.
- TenantPolicy.
Toutes les requêtes métier doivent être filtrées par le tenant courant.

Le tenant doit être déterminé côté serveur à partir d'une appartenance authentifiée et vérifiée.

Ne jamais faire confiance à un `tenant_id` transmis directement par le frontend.

## 5.3. Sécurité multi-tenant
Obligatoire :

- Vérification tenant sur les lectures.
- Vérification tenant sur les créations.
- Vérification tenant sur les modifications.
- Vérification tenant sur les suppressions.
- Vérification tenant sur les exports.
- Vérification tenant sur les téléchargements.
- Vérification tenant sur les jobs.
- Vérification tenant sur les API.
- Vérification tenant sur les notifications.
Les jobs asynchrones doivent transporter explicitement leur contexte tenant et le restaurer à l'exécution.

Créer des tests démontrant qu'un utilisateur du tenant A ne peut jamais consulter ou modifier les données du tenant B.

Les relations entre deux objets métier doivent également être validées pour garantir qu'ils appartiennent au même tenant.

---

# 6. GESTION DES UTILISATEURS ET PERMISSIONS
Créer les rôles suivants par défaut :

- Super Admin SaaS.
- Tenant Owner.
- Directeur.
- Administrateur d'agence.
- Commercial.
- Chef de projet événementiel.
- Responsable opérationnel.
- Responsable financier.
- Responsable marketing.
- Animateur.
- Technicien.
- Collaborateur.
Utiliser des permissions granulaires.

Exemples :

```
clients.view
clients.create
clients.update
clients.delete

events.view
events.create
events.update
events.delete
events.confirm
events.cancel

finance.view
quotes.create
quotes.approve
invoices.create
payments.record

team.manage
users.invite
users.manage

marketing.manage
social.publish
whatsapp.send

reports.view
settings.manage
```
Les permissions doivent être vérifiées côté serveur.

Un utilisateur ne doit pas obtenir automatiquement les permissions d'un autre rôle.

Prévoir MFA pour les comptes administrateurs.

---

# 7. MODULE CRM

## 7.1. Clients
Créer une gestion complète des entreprises et particuliers.

Informations :

- Type de client.
- Raison sociale.
- Nom commercial.
- Matricule fiscal.
- Secteur d'activité.
- Email.
- Téléphone.
- Adresse.
- Gouvernorat.
- Ville.
- Site internet.
- Source d'acquisition.
- Commercial responsable.
- Statut.
- Notes.
Fonctionnalités :

- CRUD complet.
- Recherche multicritère.
- Filtres.
- Pagination.
- Import CSV/Excel.
- Export.
- Détection des doublons.
- Historique.
- Gestion des contacts multiples.
- Documents associés.

## 7.2. Prospects
Un prospect peut être créé manuellement ou via une demande entrante.

Champs :

- Nom.
- Entreprise.
- Email.
- Téléphone.
- Source.
- Type d'événement souhaité.
- Date souhaitée.
- Ville.
- Participants.
- Budget estimé.
- Responsable commercial.
- Statut.
Prévoir la conversion d'un prospect en client et opportunité sans perdre son historique.

## 7.3. Pipeline commercial
Créer une interface Kanban configurable.

Étapes initiales :

1. Nouveau prospect.
2. Contact établi.
3. Besoin identifié.
4. Proposition en préparation.
5. Devis envoyé.
6. Négociation.
7. Gagné.
8. Perdu.
Chaque changement de statut doit être historisé.

---

# 8. MODULE EVENT MANAGEMENT
Ce module constitue le cœur du produit.

## 8.1. Événements
Créer une fiche événement contenant :

- Référence unique.
- Titre.
- Client.
- Opportunité associée.
- Type d'événement.
- Concept.
- Date de début.
- Date de fin.
- Ville.
- Gouvernorat.
- Adresse.
- Lieu.
- Coordonnées GPS.
- Nombre de participants prévu.
- Nombre de participants réel.
- Budget estimé.
- Budget réel.
- Chef de projet.
- Équipe.
- Prestataires.
- Ressources.
- Programme.
- Documents.
- Photos.
- Statut.

## 8.2. Workflow événementiel

```
DEMANDE
   |
QUALIFICATION
   |
PROPOSITION
   |
DEVIS
   |
VALIDATION CLIENT
   |
CONFIRMATION
   |
PRÉPARATION
   |
RÉALISATION
   |
CLÔTURE
   |
FACTURATION / BILAN
```
Les transitions de statut doivent être contrôlées par des règles métier.

Un événement confirmé doit disposer au minimum d'un client, d'un responsable et de dates valides.

## 8.3. Catalogue des concepts
Créer un catalogue administrable.

Chaque concept possède :

- Nom.
- Slug.
- Description.
- Catégorie.
- Images.
- Vidéos.
- Durée.
- Capacité minimale.
- Capacité maximale.
- Coût de base.
- Prix conseillé.
- Matériel requis.
- Animateurs nécessaires.
- Conditions.
- Statut actif/inactif.
Précharger les exemples suivants :

- Olympiades.
- Escape Games.
- Carthago Games.
- Build & Race.
- Pirates des Caraïbes.
- Ateliers végétaux.
- Aventures immersives.
- Ateliers créatifs.
Ne pas considérer ces exemples comme un catalogue définitif.

Un concept doit pouvoir être ajouté, modifié et archivé sans intervention technique.

## 8.4. Planning événementiel
Créer :

- Vue calendrier mensuelle.
- Vue hebdomadaire.
- Vue journalière.
- Vue liste.
- Filtrage par ville.
- Filtrage par chef de projet.
- Filtrage par statut.
- Détection des conflits de réservation.

## 8.5. Gestion opérationnelle
Créer :

- Checklists.
- Programme horaire.
- Affectations collaborateurs.
- Affectations prestataires.
- Réservation des ressources.
- Suivi logistique.
- Photos terrain.
- Compte rendu.
- Bilan final.

---

# 9. MODULE FINANCE
Gérer :

- Devis.
- Lignes de devis.
- Versions de devis.
- Factures.
- Lignes de facture.
- Paiements.
- Acomptes.
- Dépenses.
- Fournisseurs.
- Budgets.
- Rentabilité.

## 9.1. Devis
Un devis doit pouvoir être :

- Créé.
- Modifié en brouillon.
- Généré en PDF.
- Envoyé.
- Accepté.
- Refusé.
- Expiré.
- Archivé.
Conserver une version figée du devis accepté.

## 9.2. Facturation
Prévoir :

- Numérotation configurable par tenant.
- Dates d'émission et d'échéance.
- Taxes configurables.
- Devise.
- Remises.
- Acomptes.
- Paiements partiels.
- Soldes.
- Avoirs.
Ne pas coder en dur les taux fiscaux tunisiens.

Les règles fiscales et les modèles documentaires doivent être validés par un professionnel compétent avant mise en production.

## 9.3. Multi-devises
Devise par défaut : TND.

Prévoir également :

- EUR.
- USD.
Stocker les montants en DECIMAL, jamais en FLOAT.

Enregistrer les taux de conversion utilisés lors d'une opération multidevise.

## 9.4. Rentabilité
Calculer :

Marge brute = Chiffre d'affaires HT - Coûts directs HT.

Taux de marge = Marge brute / Chiffre d'affaires HT × 100.

Présenter :

- Marge prévisionnelle.
- Marge réelle.
- Dépenses engagées.
- Dépenses payées.
- Revenus facturés.
- Revenus encaissés.
Ne pas confondre chiffre d'affaires facturé et trésorerie encaissée.

---

# 10. MODULE ÉQUIPE ET PRESTATAIRES
Collaborateurs :

- Profil.
- Fonction.
- Compétences.
- Disponibilités.
- Affectations.
- Historique.
- Coûts internes.
- Planning.
Prestataires :

- Traiteurs.
- Hôtels.
- Transporteurs.
- Photographes.
- Animateurs.
- Fournisseurs.
- Lieux de réception.
Prévoir un système de notation interne et un historique des prestations.

---

# 11. MODULE MARKETING

## 11.1. Email marketing
Fonctionnalités :

- Listes de contacts.
- Segmentation.
- Modèles.
- Campagnes.
- Programmation.
- Envoi asynchrone.
- Suivi des événements email.
- Désinscription.
- Statistiques.
Prévoir une architecture permettant d'utiliser différents fournisseurs d'email.

Ne pas stocker les mots de passe SMTP en clair.

Respecter les règles de consentement et de prospection applicables.

## 11.2. Réseaux sociaux
Prévoir une intégration avec les API officielles disponibles.

Priorité :

- Instagram.
- Facebook.
Fonctionnalités :

- Connexion des comptes.
- Calendrier éditorial.
- Préparation de publications.
- Gestion des médias.
- Workflow de validation.
- Programmation.
- Publication selon les capacités des API.
- Statistiques.
Ne jamais simuler une connexion utilisateur par scraping ou automatisation non autorisée.

---

# 12. MODULE WHATSAPP BUSINESS
Utiliser la WhatsApp Business Platform officielle.

Fonctionnalités :

- Connexion du numéro professionnel.
- Réception des messages via webhook.
- Envoi de messages.
- Templates approuvés.
- Association aux clients.
- Conversations.
- Historique.
- Statuts de livraison.
- Affectation à un collaborateur.
Prévoir :

- Gestion des tokens.
- Vérification des signatures des webhooks.
- Idempotence des événements reçus.
- Journalisation.
- Gestion des erreurs.
- Respect des fenêtres de communication et des règles Meta.
Le module doit rester utilisable sans WhatsApp si l'intégration n'est pas configurée.

---

# 13. MODULE AUTOMATISATION
Créer un moteur de workflows.

Exemples de déclencheurs :

- Nouveau prospect.
- Nouveau client.
- Devis envoyé.
- Devis accepté.
- Événement confirmé.
- Événement dans 7 jours.
- Paiement reçu.
- Facture en retard.
- Événement terminé.
Actions disponibles :

- Envoyer un email.
- Envoyer un template WhatsApp.
- Créer une tâche.
- Affecter un responsable.
- Créer une notification.
- Modifier un statut autorisé.
- Déclencher un rapport.
Prévoir :

- Conditions.
- Actions.
- Délais.
- Historique des exécutions.
- Gestion des erreurs.
- Tentatives de reprise.
- Protection contre les boucles infinies.
Les workflows doivent être exécutés en arrière-plan.

---

# 14. MODULE INTELLIGENCE ARTIFICIELLE
Créer un service IA indépendant du fournisseur.

Prévoir :

- Interface AIProvider.
- Gestion des fournisseurs.
- Gestion des modèles.
- Gestion des coûts.
- Limites d'utilisation.
- Journalisation.
- Gestion des erreurs.
Fonctionnalités :

1. Génération de propositions événementielles.
2. Recommandation de concepts.
3. Estimation budgétaire.
4. Génération de devis en brouillon.
5. Génération de checklists.
6. Rédaction de réponses commerciales.
7. Création de publications marketing.
8. Analyse de rentabilité.
9. Reporting intelligent.
Exemple :

Une demande concerne un team building de 150 participants à Sousse.

L'IA doit pouvoir proposer :

- Des concepts pertinents.
- Des ressources nécessaires.
- Un planning indicatif.
- Un budget estimatif.
- Une proposition commerciale.
L'IA ne doit jamais valider automatiquement un devis, effectuer un paiement, modifier une facture émise ou envoyer une communication commerciale sans autorisation appropriée.

Les données clients ne doivent être transmises à un fournisseur IA qu'après application des règles de confidentialité et de minimisation.

---

# 15. MODULE PWA
L'application doit être installable sur ordinateur et smartphone.

Fonctionnalités :

- Manifest.
- Icônes.
- Service Worker.
- Notifications push.
- Cache des ressources statiques.
- Consultation hors ligne des données explicitement autorisées.
- Synchronisation différée.
- Gestion des conflits.
- Indicateur de connexion.
Ne jamais mettre en cache publiquement des données financières ou personnelles sensibles.

Les opérations hors ligne doivent être mises en file d'attente et validées côté serveur lors de la synchronisation.

---

# 16. INTERFACE UTILISATEUR
Créer une interface SaaS premium, moderne et responsive.

Principes :

- Navigation latérale.
- Header avec recherche globale.
- Notifications.
- Profil utilisateur.
- Sélecteur de tenant lorsque l'utilisateur appartient à plusieurs agences.
- Dashboard configurable.
- Tableaux avec filtres.
- Formulaires ergonomiques.
- Kanban.
- Calendrier.
- Graphiques.
- Modales.
- Toasts.
- États de chargement.
- Pages d'erreur.
Prévoir un mode clair et sombre.

Langue initiale : français.

Architecture i18n permettant l'ajout de l'arabe et de l'anglais.

L'interface doit supporter correctement le RTL pour l'arabe.

Créer une identité visuelle cohérente pour Falta Event OS, sans figer les couleurs dans les composants.

---

# 17. MODÈLE DE DONNÉES
Créer les migrations Laravel correspondant aux tables suivantes.

## SaaS

- tenants
- plans
- tenant_subscriptions
- tenant_user

## Authentification et sécurité

- users
- roles
- permissions
- role_permissions
- user_roles
- activity_logs

## CRM

- clients
- client_contacts
- leads
- lead_sources
- opportunities
- pipelines
- pipeline_stages

## Catalogue et événements

- event_categories
- event_concepts
- events
- event_concept_items
- event_agenda_items
- event_checklists
- event_checklist_items

## Opérations

- tasks
- event_staff
- vendors
- event_vendors
- resources
- event_resources

## Finance

- quotes
- quote_items
- invoices
- invoice_items
- payments
- expenses
- currencies
- exchange_rates

## Marketing

- campaigns
- campaign_recipients
- email_templates
- email_subscribers
- social_accounts
- social_posts

## Communication

- conversations
- messages
- integration_connections
- webhook_events

## Automatisation et IA

- automation_rules
- automation_runs
- ai_interactions

## Documents

- attachments
- event_feedback
Toutes les tables métier doivent avoir un tenant_id, sauf les tables explicitement globales de la plateforme.

Ajouter des index adaptés aux recherches par tenant, statut, date, référence et relations.

Utiliser les clés étrangères lorsque cela est pertinent.

Utiliser les suppressions logiques pour les entités métier qui doivent être archivées.

Ne pas supprimer les données financières historiques.

---

# 18. API REST
Préfixe obligatoire :

`/api/v1`

Créer des endpoints REST cohérents.

Exemples :

```
GET    /api/v1/clients
POST   /api/v1/clients
GET    /api/v1/clients/{id}
PUT    /api/v1/clients/{id}
DELETE /api/v1/clients/{id}

GET    /api/v1/leads
POST   /api/v1/leads

GET    /api/v1/opportunities
POST   /api/v1/opportunities

GET    /api/v1/events
POST   /api/v1/events
GET    /api/v1/events/{id}
PUT    /api/v1/events/{id}

GET    /api/v1/quotes
POST   /api/v1/quotes

GET    /api/v1/invoices
POST   /api/v1/invoices

POST   /api/v1/payments

GET    /api/v1/vendors
GET    /api/v1/resources

POST   /api/v1/ai/event-proposal
POST   /api/v1/whatsapp/messages
```
Prévoir :

- Pagination.
- Filtres.
- Validation.
- Réponses JSON homogènes.
- Codes HTTP corrects.
- Rate limiting.
- Autorisations.
- Documentation OpenAPI.

---

# 19. SÉCURITÉ ET CONFORMITÉ
Exigences obligatoires :

- HTTPS.
- CSRF.
- Protection XSS.
- Protection SQL Injection.
- Validation serveur.
- Rate limiting.
- MFA administrateur.
- Chiffrement des secrets.
- Gestion sécurisée des fichiers.
- Protection contre IDOR.
- Journalisation.
- Sauvegardes.
- Gestion des sessions.
- Politiques de conservation des données.
Prévoir une politique de confidentialité et des mécanismes de gestion des droits des personnes concernées, selon les réglementations applicables en Tunisie et dans les pays des clients.

Réaliser un audit spécifique avant la commercialisation.

---

# 20. TESTS ET QUALITÉ
Utiliser Pest.

Chaque module doit disposer de :

- Tests unitaires.
- Tests fonctionnels.
- Tests de validation.
- Tests de permissions.
- Tests multi-tenant.
- Tests API.
Tests prioritaires :

1. Un tenant ne peut pas consulter les clients d'un autre tenant.
2. Un tenant ne peut pas modifier les événements d'un autre tenant.
3. Un collaborateur ne peut pas accéder à une fonction interdite.
4. Les montants financiers sont calculés correctement.
5. Un paiement partiel met à jour le solde de la facture.
6. Un événement ne peut pas être confirmé sans les informations requises.
7. Une ressource ne peut pas être réservée simultanément pour deux événements incompatibles.
8. Les webhooks dupliqués ne créent pas de doublons.
9. Les jobs conservent le contexte tenant.
10. Les actions hors ligne sont synchronisées sans perte silencieuse.
Configurer GitHub Actions pour lancer les tests, les contrôles de style et l'analyse statique à chaque Pull Request.

---

# 21. SUPER ADMIN SAAS
Créer un espace indépendant réservé à l'administration de la plateforme.

Fonctionnalités :

- Dashboard SaaS.
- Gestion des tenants.
- Gestion des utilisateurs.
- Plans et abonnements.
- Quotas.
- Suivi des paiements SaaS.
- Gestion des fonctionnalités activées.
- Consommation IA.
- État des intégrations.
- Journaux d'activité.
- Support.
- Suspension et réactivation.
Le Super Admin ne doit pas disposer d'un accès métier illimité et invisible aux données des clients.

Prévoir un mécanisme d'accès de support exceptionnel, limité, autorisé et audité.

---

# 22. PHASAGE DU DÉVELOPPEMENT
GitHub Copilot doit respecter cet ordre.

## Phase 0 — Analyse et préparation

- Analyser le repository.
- Vérifier les versions.
- Identifier les fichiers existants.
- Préparer l'architecture.
- Établir le plan de développement.
- Documenter les choix.
Ne pas commencer les modules métier avant validation de la fondation.

## Phase 1 — Core SaaS

- Initialisation Laravel.
- Authentification.
- Multi-tenancy.
- Utilisateurs.
- Permissions.
- Rôles.
- Super Admin.
- Tests d'isolation.

## Phase 2 — CRM et Sales

- Clients.
- Contacts.
- Leads.
- Opportunités.
- Pipeline.
- Historique.

## Phase 3 — Event Management

- Catalogue.
- Événements.
- Planning.
- Checklists.
- Prestataires.
- Ressources.
- Équipes.

## Phase 4 — Finance

- Devis.
- Factures.
- Paiements.
- Dépenses.
- Budgets.
- Rentabilité.

## Phase 5 — Marketing et communication

- Email marketing.
- WhatsApp.
- Réseaux sociaux.
- Conversations.
- Notifications.

## Phase 6 — Automatisation et IA

- Workflow Engine.
- AI Provider.
- Assistant événementiel.
- Génération de propositions.
- Reporting.

## Phase 7 — PWA

- Installation.
- Notifications.
- Mode hors ligne.
- Synchronisation.

## Phase 8 — Commercialisation SaaS

- Abonnements.
- Quotas.
- Plans.
- Onboarding.
- Supervision.
- Facturation SaaS.

## Phase 9 — Stabilisation

- Audit de sécurité.
- Tests de charge.
- Tests de séparation des tenants.
- Optimisation SQL.
- Monitoring.
- Documentation.
- Déploiement production.

---

# 23. CRITÈRES D'ACCEPTATION
Un module ne peut être considéré comme terminé que lorsque :

- Les migrations fonctionnent.
- Les modèles sont créés.
- Les relations sont correctes.
- Les validations existent.
- Les permissions sont appliquées.
- L'isolation tenant est vérifiée.
- Les contrôleurs et services fonctionnent.
- Les interfaces sont opérationnelles.
- Les erreurs sont gérées.
- Les tests passent.
- La documentation est mise à jour.
Ne jamais utiliser des données fictives en production.

Les seeders de démonstration doivent être séparés des seeders système.

---

# 24. LIVRABLES OBLIGATOIRES
GitHub Copilot doit produire :

1. Code source Laravel.
2. Architecture frontend Vue.
3. Migrations SQL.
4. Modèles Eloquent.
5. Relations.
6. Seeders.
7. Factories.
8. Services métier.
9. Contrôleurs.
10. Form Requests.
11. Policies.
12. API REST.
13. Interfaces utilisateur.
14. Tests Pest.
15. Documentation technique.
16. Documentation d'installation.
17. Documentation API.
18. Configuration Docker.
19. Pipeline GitHub Actions.
20. Configuration PWA.

---

# 25. INSTRUCTIONS FINALES À COPILOT
Tu dois agir comme un ingénieur responsable du projet.

Avant chaque développement :

1. Lire le présent cahier des charges.
2. Examiner les fichiers existants.
3. Identifier les dépendances.
4. Vérifier les impacts architecturaux.
5. Proposer les fichiers à créer ou modifier.
6. Développer uniquement le périmètre demandé.
7. Exécuter les tests.
8. Corriger les erreurs.
9. Mettre à jour la documentation.
10. Fournir un résumé des modifications.
Ne pas prétendre qu'une intégration fonctionne sans disposer de ses identifiants et sans avoir effectué de tests réels.

Ne pas inventer de résultats de tests.

Ne pas créer de fonctionnalités fictives uniquement pour remplir le dashboard.

Ne pas contourner les permissions ou le multi-tenancy.

En cas d'ambiguïté métier importante, poser une question avant d'implémenter une règle irréversible.

**OBJECTIF FINAL : LIVRER UN SAAS ÉVÉNEMENTIEL COMPLET, SÉCURISÉ, MODULAIRE, ÉVOLUTIF ET COMMERCIALISABLE, EN COMMENÇANT PAR LE DÉPLOIEMENT OPÉRATIONNEL DE FALTA AGENCY.**
