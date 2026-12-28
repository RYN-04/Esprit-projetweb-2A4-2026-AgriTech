# AgriTech — Database diagram

Source of truth: [`schema.sql`](../schema.sql) (already includes every `migration_*.sql`). 18 tables, InnoDB, `utf8mb4`, primary keys `INT UNSIGNED AUTO_INCREMENT` (except `Limite_Energie`, whose key is `id_user`).

![AgriTech database diagram](images/database.png)

Image files: [`images/database.png`](images/database.png) (export) · [`images/database.svg`](images/database.svg) (vector).
To regenerate after a schema change: edit `generate-diagram.js`, then run `node docs/generate-diagram.js docs/images/database.svg` and re-export the PNG (open the SVG in a browser and screenshot it, or use headless Edge/Chrome).

## Drones : colonnes ajoutées

`Drone` : `types_mission`, `surface_max_ha`, `seuil_revision`, `vols_revision`, `date_revision`. `MissionDrone` : `type_mission`, `polygone`, `surface_ha`, `duree_min`, `latitude`, `longitude`, `meteo_avis`, `meteo_resume`, `code_qr`, `id_plante` (FK, SET NULL), `id_traitement` (FK, SET NULL). Détails : `schema.sql`.

## 1. Mermaid diagram (rendered by GitHub)

```mermaid
erDiagram
    USER ||--o{ MISSIONDRONE : "plans"
    DRONE ||--o{ MISSIONDRONE : "performs"
    PLANTE |o--o{ MISSIONDRONE : "surveyed by"
    TRAITEMENT |o--o| MISSIONDRONE : "created from"
    USER ||--o{ MATERIEL : "owns"
    CATEGORIEMATERIEL ||--o{ MATERIEL : "classifies"
    MATERIEL ||--o{ COMMANDEMATERIEL : "is ordered"
    USER ||--o{ COMMANDEMATERIEL : "buys / reserves"
    USER ||--o{ NOTIFICATIONMATERIEL : "is notified"
    MATERIEL |o--o{ NOTIFICATIONMATERIEL : "concerns"
    USER ||--o{ PRODUCTION_CONSOMMATION : "records"
    USER ||--o| LIMITE_ENERGIE : "sets a monthly limit"
    ENERGIE ||--o{ PRODUCTION_CONSOMMATION : "concerns"
    CATEGORIE_ENERGIE ||--o{ ENERGIE : "groups"
    USER ||--o{ RECHARGESTRIPE : "tops up"
    USER ||--o{ MOUVEMENTSOLDE : "earns / spends points"
    COMMANDEMATERIEL |o--o{ MOUVEMENTSOLDE : "is paid by"
    RECHARGESTRIPE |o--o| MOUVEMENTSOLDE : "credits"
    USER |o--o{ ENERGIE : "creates (private source)"
    USER ||--o{ PUBLICATION : "publishes"
    PUBLICATION ||--o{ COMMENTAIRE : "receives"
    USER ||--o{ COMMENTAIRE : "writes"
    USER ||--o{ PLANTE : "grows"
    USER ||--o{ DEMANDEFERMETURE : "requests closing"
    PLANTE ||--o{ TRAITEMENT : "undergoes"

    USER {
        int id_user PK
        varchar nom
        varchar prenom
        varchar email UK
        varchar password "password_hash()"
        enum role "admin | agriculteur"
        enum statut "actif | inactif"
        varchar photo "nullable, file name"
        text face_descriptor "nullable, 128 numbers (JSON)"
        tinyint archive "1 = hidden, always inactif"
        decimal solde "points, 1 = 1 TND"
    }
    DEMANDEFERMETURE {
        int id_demande PK
        int id_user FK
        text description
        datetime date_demande
        enum statut "en_attente | traitee"
    }
    DRONE {
        int id_drone PK
        varchar nom_drone
        varchar modele
        varchar etat
    }
    MISSIONDRONE {
        int id_mission PK
        int id_user FK
        int id_drone FK
        date date_mission
        varchar zone
        varchar statut
    }
    CATEGORIEMATERIEL {
        int id_categorie PK
        varchar nom_categorie UK
        varchar description "nullable"
    }
    MATERIEL {
        int id_materiel PK
        int id_user FK
        int id_categorie FK
        varchar nom
        varchar etat "Neuf | Bon état | Usé | En panne | En réparation"
        date date_acquisition "not in the future"
        decimal prix "shop, > 0"
        int quantite "shop stock"
        enum mode_offre "vente | reservation | vente_reservation"
        int seuil_alerte "low-stock threshold"
        char code_qr UK "nullable, secret code of the QR code"
        tinyint archive "1 = hidden from the shop"
    }
    COMMANDEMATERIEL {
        int id_commande PK
        int id_materiel FK
        int id_user FK "buyer"
        enum type_commande "achat | reservation"
        int quantite
        decimal prix_unitaire
        datetime date_commande
        date date_reservation "nullable"
        enum statut "confirmee | en_cours | annulee | refusee | terminee"
        enum paiement "non_paye | bloque | paye | rembourse"
        decimal commission "points kept by AgriTech"
        char code_qr UK "nullable, secret code of the contract QR code"
    }
    NOTIFICATIONMATERIEL {
        int id_notification PK
        int id_user FK "recipient"
        int id_materiel FK "nullable"
        enum type "commande | stock_bas | rupture | annulation | confirmation | refus | retour"
        varchar message
        tinyint lu
        datetime date_notif
    }
    CATEGORIE_ENERGIE {
        int id_categorie PK
        varchar nom_categorie UK
    }
    ENERGIE {
        int id_energie PK
        int id_user FK "nullable, NULL = shared"
        int id_categorie FK
        varchar nom_energie
        varchar type
    }
    PRODUCTION_CONSOMMATION {
        int id_pc PK
        int id_user FK
        int id_energie FK
        enum type_operation "Production | Consommation"
        decimal quantite "kWh, > 0"
        date date_operation
    }
    RECHARGESTRIPE {
        int id_recharge PK
        int id_user FK
        varchar session_stripe UK "nullable"
        decimal montant_eur
        decimal points
        enum statut "en_attente | payee | abandonnee"
        datetime date_creation
        datetime date_paiement "nullable"
    }
    MOUVEMENTSOLDE {
        int id_mouvement PK
        int id_user FK
        int id_commande FK "nullable"
        int id_recharge FK "nullable, unique"
        enum type "recharge | achat | reservation | remboursement | vente"
        decimal montant "+ credit, - debit"
        decimal solde_apres
        varchar libelle
        datetime date_mouvement
    }
    LIMITE_ENERGIE {
        int id_user PK, FK
        decimal limite "kWh of consumption per month"
    }
    PUBLICATION {
        int id_publication PK
        int id_user FK
        text contenu
        datetime date_pub
        varchar image "nullable"
    }
    COMMENTAIRE {
        int id_commentaire PK
        int id_user FK
        int id_publication FK
        text contenu
        datetime date_com
    }
    PLANTE {
        int id_plante PK
        int id_user FK
        varchar nom
        text description "nullable"
        varchar type
    }
    TRAITEMENT {
        int id_traitement PK
        int id_plante FK
        text description
        date date_traitement
        varchar statut
    }
```

## 2. Relationships

### 2.1 One-to-many (1-N)

| Parent (1) | Child (0..N) | Foreign key | ON DELETE |
|---|---|---|---|
| USER | MISSIONDRONE | `MissionDrone.id_user` | CASCADE |
| DRONE | MISSIONDRONE | `MissionDrone.id_drone` | RESTRICT |
| USER | MATERIEL | `Materiel.id_user` | CASCADE |
| CATEGORIEMATERIEL | MATERIEL | `Materiel.id_categorie` | RESTRICT |
| MATERIEL | COMMANDEMATERIEL | `CommandeMateriel.id_materiel` | CASCADE (but PHP refuses to delete a material with reservations `en_cours`) |
| USER | COMMANDEMATERIEL | `CommandeMateriel.id_user` (buyer) | CASCADE |
| USER | NOTIFICATIONMATERIEL | `NotificationMateriel.id_user` (recipient) | CASCADE |
| MATERIEL (optional) | NOTIFICATIONMATERIEL | `NotificationMateriel.id_materiel` | SET NULL |
| USER | PRODUCTION_CONSOMMATION | `Production_Consommation.id_user` | CASCADE |
| ENERGIE | PRODUCTION_CONSOMMATION | `Production_Consommation.id_energie` | RESTRICT |
| CATEGORIE_ENERGIE | ENERGIE | `Energie.id_categorie` | RESTRICT |
| USER (optional) | ENERGIE | `Energie.id_user` (NULL = shared source) | SET NULL |
| USER | PUBLICATION | `Publication.id_user` | CASCADE |
| PUBLICATION | COMMENTAIRE | `Commentaire.id_publication` | CASCADE |
| USER | COMMENTAIRE | `Commentaire.id_user` | CASCADE |
| USER | PLANTE | `Plante.id_user` | CASCADE |
| USER | DEMANDEFERMETURE | `DemandeFermeture.id_user` | CASCADE |
| PLANTE | TRAITEMENT | `Traitement.id_plante` | CASCADE |

All foreign keys use `ON UPDATE CASCADE`. CASCADE = deleting the parent deletes its rows; RESTRICT = the parent cannot be deleted while rows still use it.

### 2.2 Many-to-many (N-N)

There is no pure join table: each N-N relationship goes through an **association table** that carries its own data (shown in gold on the image).

| Relationship | Association table | Extra data |
|---|---|---|
| USER N ⟷ N DRONE (a user uses several drones, a drone serves several users) | MISSIONDRONE | `date_mission`, `zone`, `statut` |
| USER N ⟷ N ENERGIE (a user produces/consumes several energies) | PRODUCTION_CONSOMMATION | `type_operation`, `quantite`, `date_operation` |
| USER N ⟷ N PUBLICATION (a user comments several publications) | COMMENTAIRE | `contenu`, `date_com` |
| USER N ⟷ N MATERIEL (a farmer buys / reserves other farmers' materials) | COMMANDEMATERIEL | `type_commande`, `quantite`, `prix_unitaire`, `date_reservation`, `statut` |

### 2.3 One-to-one (1-1)

None.

## 3. Data dictionary

### User
| Column | SQL type | Key | Description |
|---|---|---|---|
| `id_user` | INT UNSIGNED | PK | Identifier |
| `nom` | VARCHAR(100) | | Last name |
| `prenom` | VARCHAR(100) | | First name |
| `email` | VARCHAR(190) | UNIQUE | Login email |
| `password` | VARCHAR(255) | | `password_hash()` output, never plain text |
| `role` | ENUM('admin','agriculteur') | | Default `agriculteur` |
| `statut` | ENUM('actif','inactif') | | Default `actif`; `inactif` = cannot log in |
| `photo` | VARCHAR(255) NULL | | Profile picture file name (`Views/uploads/avatars/`), NULL = none |
| `face_descriptor` | TEXT NULL | | Face ID: JSON array of 128 numbers (no image stored), NULL = not enrolled |
| `archive` | TINYINT(1) | | Default 0; 1 = archived by the admin: hidden from the users list, always `inactif` |
| `solde` | DECIMAL(12,2) | | Balance in points, default 0; always the sum of the user's `MouvementSolde` |

### DemandeFermeture
| Column | SQL type | Key | Description |
|---|---|---|---|
| `id_demande` | INT UNSIGNED | PK | Identifier |
| `id_user` | INT UNSIGNED | FK → User | User asking to close their account |
| `description` | TEXT | | Reason given by the user |
| `date_demande` | DATETIME | | Default `CURRENT_TIMESTAMP` |
| `statut` | ENUM('en_attente','traitee') | | Default `en_attente` |

### Drone
| Column | SQL type | Key | Description |
|---|---|---|---|
| `id_drone` | INT UNSIGNED | PK | Identifier |
| `nom_drone` | VARCHAR(100) | | Drone name |
| `modele` | VARCHAR(100) | | Model |
| `etat` | VARCHAR(50) | | Condition |

### MissionDrone
| Column | SQL type | Key | Description |
|---|---|---|---|
| `id_mission` | INT UNSIGNED | PK | Identifier |
| `id_user` | INT UNSIGNED | FK → User | Farmer who plans the mission |
| `id_drone` | INT UNSIGNED | FK → Drone | Drone used |
| `date_mission` | DATE | | Mission date |
| `zone` | VARCHAR(150) | | Area covered |
| `statut` | VARCHAR(50) | | Mission status |

### CategorieMateriel
| Column | SQL type | Key | Description |
|---|---|---|---|
| `id_categorie` | INT UNSIGNED | PK | Identifier |
| `nom_categorie` | VARCHAR(100) | UNIQUE | Category name (unique, case-insensitive check in PHP) |
| `description` | VARCHAR(255) NULL | | Short description (optional) |

### Materiel
| Column | SQL type | Key | Description |
|---|---|---|---|
| `id_materiel` | INT UNSIGNED | PK | Identifier |
| `id_user` | INT UNSIGNED | FK → User | Owner |
| `id_categorie` | INT UNSIGNED | FK → CategorieMateriel | Category |
| `nom` | VARCHAR(150) | | Equipment name (unique per owner and category, checked in PHP) |
| `etat` | VARCHAR(50) | | Condition — whitelist: `Neuf`, `Bon état`, `Usé`, `En panne`, `En réparation` |
| `date_acquisition` | DATE | | Purchase date (not in the future, not before 1950) |
| `prix` | DECIMAL(10,2) | | Shop: unit price in TND (> 0) |
| `quantite` | INT UNSIGNED | | Shop: stock (0–9 999), lowered by each purchase / reservation |
| `mode_offre` | ENUM('vente','reservation','vente_reservation') | | Shop: buy only, reserve only, or both |
| `seuil_alerte` | INT UNSIGNED | | Shop: owner notified when the stock goes ≤ this value (default 2) |
| `code_qr` | CHAR(16) ascii | UK, NULL | Random secret code of the QR code, created on first use |
| `archive` | TINYINT(1) | | Default 0; 1 = archived: hidden from the shop, contracts still valid |

### CommandeMateriel
| Column | SQL type | Key | Description |
|---|---|---|---|
| `id_commande` | INT UNSIGNED | PK | Identifier |
| `id_materiel` | INT UNSIGNED | FK → Materiel | Ordered material |
| `id_user` | INT UNSIGNED | FK → User | Buyer (never the owner of the material) |
| `type_commande` | ENUM('achat','reservation') | | Purchase or reservation |
| `quantite` | INT UNSIGNED | | Units ordered (1 to the stock at order time) |
| `prix_unitaire` | DECIMAL(10,2) | | Price copied at order time |
| `date_commande` | DATETIME | | Default `CURRENT_TIMESTAMP` |
| `date_reservation` | DATE NULL | | Reservation only: today to today + 90 days |
| `statut` | ENUM('confirmee','en_cours','annulee','refusee','terminee') | | `achat` = `confirmee`. `reservation` = `en_cours` (waiting for the seller), then `confirmee` (seller accepts), `refusee` (seller refuses, stock restored) or `annulee` (buyer / admin cancels, stock restored); an accepted reservation becomes `terminee` when the seller marks the material as returned (from the reservation date, stock restored) |
| `paiement` | ENUM('non_paye','bloque','paye','rembourse') | | Points of the buyer: held, given to the seller, or given back; `non_paye` = order older than the balance |
| `commission` | DECIMAL(10,2) | | Points kept by AgriTech when the seller is paid |
| `code_qr` | CHAR(16) ascii | UK, NULL | Random secret code of the contract QR code, created on first use |

### NotificationMateriel
| Column | SQL type | Key | Description |
|---|---|---|---|
| `id_notification` | INT UNSIGNED | PK | Identifier |
| `id_user` | INT UNSIGNED | FK → User | Recipient (owner of the material) |
| `id_materiel` | INT UNSIGNED NULL | FK → Materiel | Material concerned (NULL if deleted) |
| `type` | ENUM('commande','stock_bas','rupture','annulation','confirmation','refus','retour') | | New order, low stock, out of stock, cancelled reservation (to the seller); reservation accepted / refused / material returned (to the buyer) |
| `message` | VARCHAR(255) | | Text shown to the user |
| `lu` | TINYINT(1) | | 0 = unread (counted in the navbar badge) |
| `date_notif` | DATETIME | | Default `CURRENT_TIMESTAMP` |

### Categorie_Energie
| Column | SQL type | Key | Description |
|---|---|---|---|
| `id_categorie` | INT UNSIGNED | PK | Identifier |
| `nom_categorie` | VARCHAR(100) | UNIQUE | Category name — fixed: `Durable` / `Non durable` |

### Energie
| Column | SQL type | Key | Description |
|---|---|---|---|
| `id_energie` | INT UNSIGNED | PK | Identifier |
| `id_user` | INT UNSIGNED NULL | FK → User | Farmer who created the source; NULL = created by an admin (shared with everyone) |
| `id_categorie` | INT UNSIGNED | FK → Categorie_Energie | Category |
| `nom_energie` | VARCHAR(100) | | Energy name |
| `type` | VARCHAR(50) | | Energy type |

### Production_Consommation
| Column | SQL type | Key | Description |
|---|---|---|---|
| `id_pc` | INT UNSIGNED | PK | Identifier |
| `id_user` | INT UNSIGNED | FK → User | Farmer |
| `id_energie` | INT UNSIGNED | FK → Energie | Energy concerned |
| `type_operation` | ENUM('Production','Consommation') | | Operation type |
| `quantite` | DECIMAL(10,2) | | Quantity in kWh (must be > 0) |
| `date_operation` | DATE | | Operation date |

### RechargeStripe
| Column | SQL type | Key | Description |
|---|---|---|---|
| `id_recharge` | INT UNSIGNED | PK | Identifier (sent to Stripe as reference) |
| `id_user` | INT UNSIGNED | FK → User | Who tops up |
| `session_stripe` | VARCHAR(255) ascii NULL | UNIQUE | Stripe Checkout Session id |
| `montant_eur` | DECIMAL(8,2) | | Amount paid, in euros |
| `points` | DECIMAL(12,2) | | Points credited when paid |
| `statut` | ENUM('en_attente','payee','abandonnee') | | Default `en_attente` |
| `date_creation` / `date_paiement` | DATETIME / DATETIME NULL | | Opened / paid |

### MouvementSolde
| Column | SQL type | Key | Description |
|---|---|---|---|
| `id_mouvement` | INT UNSIGNED | PK | Identifier |
| `id_user` | INT UNSIGNED | FK → User | Whose balance changed |
| `id_commande` | INT UNSIGNED NULL | FK → CommandeMateriel | Order concerned (`SET NULL` if deleted) |
| `id_recharge` | INT UNSIGNED NULL | FK → RechargeStripe, UNIQUE | Top-up concerned: credited at most once |
| `type` | ENUM('recharge','achat','reservation','remboursement','vente') | | Kind of movement |
| `montant` | DECIMAL(12,2) | | Points: positive = credit, negative = debit |
| `solde_apres` | DECIMAL(12,2) | | Balance after the movement |
| `libelle` | VARCHAR(255) | | Text shown in the history |
| `date_mouvement` | DATETIME | | Default `CURRENT_TIMESTAMP` |

### Limite_Energie
| Column | SQL type | Key | Description |
|---|---|---|---|
| `id_user` | INT UNSIGNED | PK, FK → User | Farmer (one limit per user) |
| `limite` | DECIMAL(10,2) | | Monthly consumption limit in kWh |

### Publication
| Column | SQL type | Key | Description |
|---|---|---|---|
| `id_publication` | INT UNSIGNED | PK | Identifier |
| `id_user` | INT UNSIGNED | FK → User | Author |
| `contenu` | TEXT | | Text |
| `date_pub` | DATETIME | | Default `CURRENT_TIMESTAMP` |
| `image` | VARCHAR(255) NULL | | Stored image file name (optional) |

### Commentaire
| Column | SQL type | Key | Description |
|---|---|---|---|
| `id_commentaire` | INT UNSIGNED | PK | Identifier |
| `id_user` | INT UNSIGNED | FK → User | Author |
| `id_publication` | INT UNSIGNED | FK → Publication | Commented publication |
| `contenu` | TEXT | | Text |
| `date_com` | DATETIME | | Default `CURRENT_TIMESTAMP` |

### Plante
| Column | SQL type | Key | Description |
|---|---|---|---|
| `id_plante` | INT UNSIGNED | PK | Identifier |
| `id_user` | INT UNSIGNED | FK → User | Owner |
| `nom` | VARCHAR(150) | | Plant name |
| `description` | TEXT NULL | | Description (optional) |
| `type` | VARCHAR(50) | | Plant type |

### Traitement
| Column | SQL type | Key | Description |
|---|---|---|---|
| `id_traitement` | INT UNSIGNED | PK | Identifier |
| `id_plante` | INT UNSIGNED | FK → Plante | Treated plant |
| `description` | TEXT | | Treatment description |
| `date_traitement` | DATE | | Treatment date |
| `statut` | VARCHAR(50) | | Treatment status |
