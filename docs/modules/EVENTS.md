# Module Events (Event Management)

> Phase 3 — CDC §8, cœur du produit. Namespace : `App\Modules\Events`. Routes : `/events`, `/concepts`, middleware `['web','auth','verified','tenant']`.

## Périmètre livré (itération 3a)

| Entité | Table | Détails |
|---|---|---|
| Catégorie | `event_categories` | Par tenant |
| Concept | `event_concepts` | Catalogue administrable (CDC §8.3) : durée, capacités, coût de base/prix conseillé (DECIMAL TND), animateurs requis, archivage `is_active`. **Préchargé** avec les 8 exemples du CDC à la création du tenant |
| Événement | `events` | Fiche complète CDC §8.1 : **référence unique par tenant `EV-AAAA-NNNN`** (non fillable, générée par `EventReferenceGenerator` avec retry anti-collision), client/opportunité (CRM), concept, dates, lieu + GPS, participants prévus/réels, budgets estimé/réel, chef de projet, statut, soft delete, historique activitylog |
| Équipe | `event_staff` | Affectations collaborateurs (validées `TenantMember`), rôle libre |
| Checklist | `event_checklists` + `event_checklist_items` | Checklists multiples, items cochables, position |

**Itération 3b (livrée)** : prestataires (`app/Modules/Vendors`, 7 types CDC §10, notation interne par prestation via `event_vendors.rating`, moyenne affichée), ressources (`resources`) et **réservations avec détection de conflits** (`ReserveResourceAction` : chevauchement de créneaux refusé, événements annulés ignorés, dates obligatoires — test prioritaire CDC §20-7). Reste : médias (photos) via medialibrary ; programme horaire structuré.

## Workflow de statuts (CDC §8.2)

Enum `EventStatus` : demande → qualification → proposition → devis → validation_client → confirmé → préparation → réalisation → clôture → facturation ; annulation possible jusqu'à la préparation incluse. **Transitions strictement contrôlées** par `ChangeEventStatusAction` :

- transition hors workflow → erreur de validation ;
- **confirmation** : exige client + chef de projet + dates valides **et** la permission `events.confirm` ;
- **annulation** : permission `events.cancel` ;
- chaque changement historisé (`activity_log`, event `status_changed`, from/to).

## Points d'architecture

- **Dépendance inter-modules assumée et unidirectionnelle** : Events → CRM (FK `client_id`, `opportunity_id`). L'inverse est interdit (le CRM ignore Events) — à verrouiller par test d'architecture au fil des modules.
- Catalogue par défaut : listener `SeedEventsDefaults` sur `TenantCreated` ; rattrapage : `php artisan events:sync-defaults`.
- Catalogue administrable par la permission `settings.manage` ; lecture par `events.view`.

## UI

`resources/js/pages/events/` : `Index` (liste filtrable statut/ville/chef de projet + **vue calendrier mensuelle** maison), `Show` (fiche, sélecteur de transitions autorisées uniquement, équipe, checklists avec progression, historique), `concepts/Index` (catalogue en cartes, édition inline). Sidebar : Événements, Catalogue.

## Tests

`tests/Feature/Events/` : catalogue préchargé, CRUD + référence auto et séquences indépendantes par tenant, isolation inter-tenants, `SameTenant` sur client, permissions par rôle, workflow (transitions interdites, prérequis de confirmation, permissions confirm/cancel, historisation), équipe (`TenantMember`) et checklists.
