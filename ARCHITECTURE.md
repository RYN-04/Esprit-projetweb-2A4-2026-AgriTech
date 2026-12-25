# ARCHITECTURE.md — AgriTech (MVC, Front Office & Back Office)

## 1. Overview

**MVC** architecture following the Esprit web workshop. There is no router or framework: every page is a PHP file opened directly, which includes its Controller and calls it.

```
   Browser ──► Views/<page>.php ──require──► Controllers/<Entity>Controller.php ──► config::getConnexion() ──► MySQL
                    ▲                                   │
                    └──────── data (arrays / Models) ───┘        Models/<Entity>.php = entity classes
```

| Interface | Audience | Where | Identity |
|---|---|---|---|
| **Front Office** | Farmer | `index.php`, `Views/*.php`, `Views/<module>/` | Green & gold (`style.css`) |
| **Back Office** | Administrator | `Views/admin/` | Olive `#606C38`, dark olive `#283618`, sage `#A3B18A`, beige `#DAD7CD`, cream `#F5F3EB` (`back.css` + `admin.css`) |

## 2. Folder structure

✅ = exists today · 🕓 = planned (link already wired in the menus, or to be created)

```
AgriTech/                          (served by XAMPP at http://localhost/web/AgriTech/)
├── index.php                  ✅  Home page (Front Office)
├── config.php                 ✅  class config — PDO singleton: config::getConnexion()
├── schema.sql                 ✅  The only file to import: `agritech` database, tables, test accounts and data
├── seed.sql                   ✅  Empty (the test data is now in schema.sql)
├── README.md / RULES.md / PROJECT.md / ARCHITECTURE.md / TASKS.md
├── docs/                      ✅  diagram.md (database diagram), images/database.png|svg, generate-diagram.js
├── Models/                    ✅  (empty) entity classes: User.php, Drone.php, MissionDrone.php,
│                                  Materiel.php, CategorieMateriel.php, Energie.php, CategorieEnergie.php,
│                                  ProductionConsommation.php, Publication.php, Commentaire.php,
│                                  Plante.php, Traitement.php
├── Controllers/               ✅  (empty) UserController.php, DroneController.php, MaterielController.php,
│                                  EnergieController.php, ForumController.php, PlanteController.php
└── Views/
    ├── includes/              ✅  Front Office shared parts
    │   ├── head.php               <meta>, <title>, fonts, style.css, main.js
    │   ├── navbar.php             top menu (modules + Connexion / Inscription)
    │   └── footer.php             footer (also used by the admin pages)
    ├── login.php              ✅  Login page (static prototype for now)
    ├── register.php           ✅  Sign-up page (static prototype for now)
    ├── admin/                 ✅  Back Office
    │   ├── dashboard.php          dashboard (sample figures for now)
    │   └── includes/
    │       ├── head.php           <head> content: style.css + back.css + admin.css
    │       └── sidebar.php        side menu (dashboard, modules, users)
    ├── assets/                ✅
    │   ├── css/style.css          Front theme + shared base
    │   ├── css/back.css           Back theme (overrides the colour variables)
    │   ├── css/admin.css          Back layout (sidebar, topbar)
    │   ├── js/main.js             UI only: mobile menu, scroll reveal
    │   └── img/logo.png
    ├── drones/drones.php            🕓  module entry pages — see §4.3
    ├── materiel/                    ✅  Matériel shop (farmer): materiel.php (shop), commander.php (buy / reserve),
    │                                    mes_materiels.php (my listings + add), edit.php, delete.php, commandes.php,
    │                                    annuler.php, notifications.php, notif_action.php, archiver.php,
    │                                    solde.php, recharge.php, recharge_retour.php, stripe_webhook.php (Stripe),
    │                                    qr.php, qr_export.php (PNG), contrat.php (PDF), verifier.php + qr.js (scan),
    │                                    includes/{init,helpers,tabs,form,filters,table,qr_card,QrCode,ContratPdf}.php, materiel.css, materiel.js
    ├── energie/installations.php    🕓
    ├── forum/forum.php              🕓
    ├── plantes/                     ✅  Plantes (farmer): plantes.php (list + add), plante_edit.php, plante_delete.php,
    │                                    traitements.php (list + add), traitement_edit.php, traitement_delete.php,
    │                                    includes/{init,helpers,plante_form,traitement_form}.php, plantes.css, plantes.js (JS validation)
    ├── 403.php                      ✅  access denied page
    ├── includes/security.php        ✅  CSRF + access guards (included by session.php)
    ├── includes/validation.php      ✅  shared PHP validation for admin forms
    ├── admin/admin_users/           ✅  user management (admin): users, add, edit, delete, statut, archiver
    ├── admin/admin_materiel/        ✅  Matériel (admin): materiels, materiel_edit, materiel_delete, commandes,
    │                                    commande_annuler, categories, categorie_edit, categorie_delete,
    │                                    materiel_qr, materiel_archiver, soldes, export (PDF / Excel)
    └── admin/admin_plantes/         ✅  Plantes (admin): plantes, plante_edit, plante_delete,
                                         traitements, traitement_edit, traitement_delete
```

## 3. Responsibilities per layer

| Layer | Does | Never does |
|---|---|---|
| **Model** (`Models/User.php`) | Private attributes = table columns, constructor, getters/setters | SQL, HTML, `$_POST`, `$_SESSION` |
| **Controller** (`Controllers/UserController.php`) | CRUD methods with **prepared** PDO queries via `config::getConnexion()`, validation, role checks | HTML output |
| **View** (`Views/...php`) | Read the request, call the Controller, check CSRF/session, display escaped data and forms, JS validation | SQL |

### Example (pattern to follow)

```php
// Models/User.php
class User
{
    public function __construct(
        private ?int $idUser, private string $nom, private string $prenom,
        private string $email, private string $password, private string $role = 'agriculteur'
    ) {}
    public function getNom(): string { return $this->nom; }
    // ... other getters / setters
}

// Controllers/UserController.php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Models/User.php';

class UserController
{
    public function addUser(User $u): void
    {
        $sql = 'INSERT INTO User (nom, prenom, email, password, role)
                VALUES (:nom, :prenom, :email, :password, :role)';
        $query = config::getConnexion()->prepare($sql);
        $query->execute([
            'nom' => $u->getNom(), 'prenom' => $u->getPrenom(), 'email' => $u->getEmail(),
            'password' => password_hash($u->getPassword(), PASSWORD_DEFAULT), 'role' => $u->getRole(),
        ]);
    }
}

// Views/admin/admin_users/users.php
require_once __DIR__ . '/../../../Controllers/UserController.php';
$users = (new UserController())->listUsers();
```

## 4. Views: shared includes and paths

### 4.1 Front Office page

Each page first includes `session.php` (mandatory, see `RULES.md` §4), sets three variables, then includes the shared parts:

```php
<?php
require_once __DIR__ . '/includes/session.php';  // ALWAYS first: session + up-to-date role/status

$pageTitle   = 'Connexion - AgriTech';
$currentPage = 'login';   // highlights the menu entry
$basePath    = '';        // relative path from the page to Views/  ('' in Views/, 'Views/' in index.php, '../' in Views/<module>/)
?>
<head><?php require_once __DIR__ . '/includes/head.php'; ?></head>
<body>
  <?php require_once __DIR__ . '/includes/navbar.php'; ?>
  <main>...</main>
  <?php require_once __DIR__ . '/includes/footer.php'; ?>
</body>
```

### 4.2 Back Office page

Pages in `Views/admin/` start with `require_once __DIR__ . '/../includes/session.php';`, then include `admin/includes/head.php`, `admin/includes/sidebar.php` (set `$currentPage`: `dashboard`, `drones`, `materiel`, `energie`, `forum`, `plantes`, `users`) and the shared `../includes/footer.php`. Layout: `.admin-wrap` › `.sidebar` + `.admin-main` (`.topbar` + `<main>`). See `dashboard.php`.

### 4.3 Module entry pages (auto-linked)

`Views/includes/navbar.php` and `Views/admin/includes/sidebar.php` already link to the module pages below. A link stays `#` ("bientôt disponible") until the file exists, then activates by itself.

| Module | `$currentPage` key | Entry file |
|---|---|---|
| Drones | `drones` | `Views/drones/drones.php` |
| Matériel | `materiel` | `Views/materiel/materiel.php` |
| Énergie | `energie` | `Views/energie/installations.php` |
| Forum | `forum` | `Views/forum/forum.php` |
| Plantes | `plantes` | `Views/plantes/plantes.php` (admin: `Views/admin/admin_plantes/plantes.php`) |
| Utilisateurs (admin) | `users` | `Views/admin/admin_users/users.php` |

Per the navbar comment, a module may have its own menu in `Views/<module>/includes/navbar.php`.

> ⚠️ The admin sidebar points to the **same** files as the front navbar (`Views/<module>/...`). The team must decide whether a module's admin pages live in `Views/<module>/` (with a role check) or in `Views/admin/<module>/` (and then update the sidebar links).

## 5. Database (`schema.sql`)

InnoDB, `utf8mb4`, `INT UNSIGNED AUTO_INCREMENT` primary keys. `ON DELETE CASCADE` from `User` to the user's data; `ON DELETE RESTRICT` on reference tables (`Drone`, `CategorieMateriel`, `Categorie_Energie`, `Energie`; `Energie.id_user` is `SET NULL`).

### 5.1 Entities and attributes

| Table | Columns (PK / FK) |
|---|---|
| **User** | `id_user` PK, `nom`, `prenom`, `email` (unique), `password` (hash), `role` ENUM(`admin`,`agriculteur`), `statut` ENUM(`actif`,`inactif`, default `actif`), `archive` (0/1), `solde` (points) — *`statut` added to the original diagram for enable/disable* |
| **MissionDrone** | `id_mission` PK, `id_user` FK, `id_drone` FK, `date_mission`, `zone`, `statut` |
| **Drone** | `id_drone` PK, `nom_drone`, `modele`, `etat` |
| **Materiel** | `id_materiel` PK, `id_user` FK, `id_categorie` FK, `nom`, `etat` (whitelist), `date_acquisition`, `prix`, `quantite`, `mode_offre`, `seuil_alerte`, `code_qr` (unique, secret), `archive` (0/1) |
| **CategorieMateriel** | `id_categorie` PK, `nom_categorie` (unique), `description` (nullable) |
| **RechargeStripe** | `id_recharge` PK, `id_user` FK, `session_stripe` (unique), `montant_eur`, `points`, `statut`, `date_creation`, `date_paiement` |
| **MouvementSolde** | `id_mouvement` PK, `id_user` FK, `id_commande` FK (nullable), `id_recharge` FK (nullable, unique), `type`, `montant`, `solde_apres`, `libelle`, `date_mouvement` |
| **Production_Consommation** | `id_pc` PK, `id_user` FK, `id_energie` FK, `type_operation` ENUM(`Production`,`Consommation`), `quantite` DECIMAL(10,2) (kWh), `date_operation` |
| **Energie** | `id_energie` PK, `id_user` FK (nullable: NULL = shared source created by an admin), `id_categorie` FK, `nom_energie`, `type` |
| **Categorie_Energie** | `id_categorie` PK, `nom_categorie` (unique) |
| **Publication** | `id_publication` PK, `id_user` FK, `contenu`, `date_pub`, `image` (nullable) |
| **Commentaire** | `id_commentaire` PK, `id_user` FK, `id_publication` FK, `contenu`, `date_com` |
| **Plante** | `id_plante` PK, `id_user` FK, `nom`, `description` (nullable), `type` |
| **Traitement** | `id_traitement` PK, `id_plante` FK, `description`, `date_traitement`, `statut` |

### 5.2 Diagram

Full diagram (PK, FK, 1-N and N-N relationships, data dictionary): [`docs/diagram.md`](docs/diagram.md)

![AgriTech database diagram](docs/images/database.png)

## 6. Security in the architecture

| Mechanism | Where |
|---|---|
| PDO connection | `config.php` (`config::getConnexion()`, exceptions enabled, `FETCH_ASSOC`) |
| Prepared queries | Controllers |
| Password hashing | `UserController` (`password_hash` / `password_verify`) |
| Roles | Two roles only: `admin` and `agriculteur` (`User.role`, details in `PROJECT.md` §6). Stored in `$_SESSION['role']` at login |
| Session | `Views/includes/session.php`, included at the top of every page: starts a secure session (`HttpOnly`, `SameSite=Lax`, `use_strict_mode`), logs out after 30 min of inactivity (`SESSION_TIMEOUT`), and re-reads the user from the database (role/status changes apply without re-login; deleted or `inactif` account = logged out) |
| Role check | `requireLogin()` / `requireRole('admin')` from `Views/includes/security.php`, one line at the top of every protected page. Visitor → login page, wrong role → `Views/403.php` |
| CSRF token | `csrfField()` inside every POST form, `csrfCheck()` at the start of the POST handling (both in `security.php`). Used by login, register, profile, admin add / edit / delete / statut |
| Login brute force | `login.php`: 5 wrong passwords → 5 minutes lock (counted in the session) |
| Server-side validation | Controllers (or the page, before calling the Controller) |
| Client-side validation | `Views/assets/js/validation.js` (rules as `data-*` attributes on the inputs) |
| XSS escaping | Views (`htmlspecialchars`) |

## 7. User management module (detail)

| Action | Page | Controller method | Allowed for |
|---|---|---|---|
| Sign up (always creates `agriculteur`) | `Views/register.php` ✅ | `UserController::addUser`, `emailExists` | visitor |
| Log in / log out (redirect by role) | `Views/login.php` ✅, `Views/logout.php` ✅ | `UserController::getUserByEmail` + `password_verify` | visitor / logged in |
| Profile, edit, password | `Views/profile.php` | `UserController::updateUser`, `changePassword` | `agriculteur`, `admin` |
| List (search, role/status filter, sort) | `Views/admin/admin_users/users.php` | `UserController::listUsersFiltered` | `admin` |
| Edit (including role and statut) | `Views/admin/admin_users/edit.php` | `getUserById`, `updateUser` | `admin` |
| Enable / disable an account (POST + CSRF) | `Views/admin/admin_users/statut.php` | `updateStatut` | `admin` |
| Create (can choose the role) | `Views/admin/admin_users/add.php` | `addUser` | `admin` |
| Delete (POST + CSRF; refused if the user has material contracts: archive the account) | `Views/admin/admin_users/delete.php` | `deleteUser` | `admin` |
| Archive / restore an account (POST + CSRF, never your own) | `Views/admin/admin_users/archiver.php` | `archiverUser` | `admin` |

✅ = implemented.

## 7bis. Matériel module — shop between farmers (detail)

Entities: `CategorieMateriel` (1) ⟶ (N) `Materiel` (a listing: price, stock, mode, alert threshold) ⟶ (N) `CommandeMateriel` (purchase / reservation by another farmer), and `NotificationMateriel` (messages for the owner). Business rules RM1–RM32 are in `ROADMAP.md` §2 and §7; tests in `docs/tests-materiel.md` and `docs/guide-tests-materiel.md`.

| Action | Page | Controller method | Allowed for |
|---|---|---|---|
| Shop: other active farmers' listings (JOIN category + seller), filters, sort by price | `Views/materiel/materiel.php` | `MaterielController::listBoutique`, `estDisponible`, `peutAcheter`, `peutReserver` | logged in (farmer or admin) |
| Buy / reserve (quantity ≤ stock, reservation date ≤ +90 days); stock lowered + owner notified in **one transaction** (`SELECT … FOR UPDATE`) | `Views/materiel/commander.php` | `CommandeMaterielController::validate`, `passerCommande` | any logged-in user, never on their own listing |
| My listings (JOIN category, stats, stock alerts) + add | `Views/materiel/mes_materiels.php` | `MaterielController::listMateriels($me)`, `getStats($me)`, `validate`, `fromForm`, `addMateriel` | any logged-in user (owner = session, account must be active) |
| Edit / delete my listing (owner in the `WHERE`; delete refused with running reservations or contracts) | `Views/materiel/edit.php`, `delete.php` | `getMaterielForUser`, `updateMateriel(…, $me)`, `deleteMateriel(…, $me)` | owner only |
| Archive / restore a listing (POST + CSRF; orders and contracts kept) | `Views/materiel/archiver.php`, `Views/admin/admin_materiel/materiel_archiver.php` | `archiverMateriel` | owner or `admin` |
| My purchases / reservations, orders received, cancel a reservation (stock restored) | `Views/materiel/commandes.php`, `annuler.php` | `listAchats`, `listVentes`, `getStats($me)`, `peutAnnuler`, `annulerReservation(…, $me)` | buyer only for cancel |
| Notifications (order, low stock, out of stock, cancellation), mark read, delete read; navbar badge | `Views/materiel/notifications.php`, `notif_action.php`, `Views/includes/navbar.php` | `NotificationMaterielController::listForUser`, `countUnread`, `markRead`, `markAllRead`, `deleteRead` | recipient only |
| Moderate all listings (filters, sort, edit, delete) — no add form (the admin publishes from « Mes annonces » in the Front Office) | `Views/admin/admin_materiel/materiels.php`, `materiel_edit.php`, `materiel_delete.php` | `listMateriels`, `getStats`, `listOwners`, `updateMateriel`, `deleteMateriel` | `admin` |
| All orders (search, filters, sort, stats), cancel a running reservation | `Views/admin/admin_materiel/commandes.php`, `commande_annuler.php` | `CommandeMaterielController::listAll`, `getStats`, `annulerReservation(…, null)` | `admin` |
| Export the displayed list (same filters / sort) to PDF or Excel — listings, categories, orders | `Views/admin/admin_materiel/export.php` (+ `includes/PdfExport.php`, `includes/XlsxExport.php`, `includes/export_buttons.php`) | same Controller list methods; files written without library (PDF 1.4 Helvetica WinAnsi, Office Open XML with `ZipArchive`) | `admin` |
| QR code of a listing: page, PNG download (owner / admin) | `Views/materiel/qr.php`, `qr_export.php`, `Views/admin/admin_materiel/materiel_qr.php` (+ `Views/materiel/includes/QrCode.php`, `qr_card.php`) | `QrMaterielController::texteMateriel`, `detailsMateriel` | logged in (download: owner or `admin`) |
| PDF contract of a purchase or an accepted reservation, with a QR code | `Views/materiel/contrat.php` (+ `includes/ContratPdf.php`, extends `PdfExport`) | `CommandeMaterielController::getCommandeById`, `aContrat`, `QrMaterielController::texteContrat` | buyer, seller or `admin` |
| Verify a QR code (camera, picture read in the browser with `Views/assets/vendor/jsqr`, or typed code) | `Views/materiel/verifier.php`, `qr.js` | `QrMaterielController::validateContenu`, `verifier` | logged in |
| Balance: top-up on Stripe Checkout, held points, history | `Views/materiel/solde.php`, `recharge.php`, `recharge_retour.php` | `SoldeController::creerRecharge`, `traiterSession`, `verifierEnAttente`, `listMouvements`; `StripeController::creerSession`, `lireSession` | logged in (own balance) |
| Stripe webhook (no session, signed by Stripe) | `Views/materiel/stripe_webhook.php` | `StripeController::signatureValide`, `SoldeController::traiterSession` | Stripe |
| Payments and points of everybody (read only), commissions | `Views/admin/admin_materiel/soldes.php` | `SoldeController::getStats`, `listMouvements` | `admin` |
| Categories CRUD (unique name, delete refused if used, search, sort) | `Views/admin/admin_materiel/categories.php`, `categorie_edit.php`, `categorie_delete.php` | `CategorieMaterielController` | `admin` |

Client validation: `Views/materiel/materiel.js` (`data-materiel-form="categorie|materiel|commande|filtre"`), same rules and messages as the Controllers.

## 7ter. Plantes module (detail)

Two entities linked by a join: `Plante` (1) ⟶ (N) `Traitement`; a plant belongs to one farmer (`Plante.id_user`). Business rules RP1–RP9 are in `Controllers/PlanteController.php` and listed in `docs/regles-plantes.md`.

| Action | Page | Controller method | Allowed for |
|---|---|---|---|
| My plants (JOIN owner + LEFT JOIN treatments, filters, sort, stats, « à traiter » alert) + add | `Views/plantes/plantes.php` | `listPlantes($me, …)`, `getStats($me)`, `plantesATraiter($me)`, `validatePlante`, `addPlante` | logged in (own data) |
| Edit / delete my plant (owner checked in the Controller) | `Views/plantes/plante_edit.php`, `plante_delete.php` | `getPlanteById($id, $me)`, `updatePlante(…, $me)`, `deletePlante($id, $me)` | owner only |
| My treatments (JOIN plant, filters, sort) + add | `Views/plantes/traitements.php` (`?id_plante=N` for one plant) | `listTraitements($me, …)`, `validateTraitement`, `addTraitement` | logged in (own data) |
| Edit / delete my treatment | `Views/plantes/traitement_edit.php`, `traitement_delete.php` | `getTraitementById($id, $me)`, `updateTraitement(…, $me)`, `deleteTraitement($id, $me)` | owner of the plant only |
| All plants: list, add for a farmer, edit, delete | `Views/admin/admin_plantes/plantes.php`, `plante_edit.php`, `plante_delete.php` | same methods with `$idUser = null` | `admin` |
| All treatments: list, add on any plant, edit, delete | `Views/admin/admin_plantes/traitements.php`, `traitement_edit.php`, `traitement_delete.php` | same methods with `$idUser = null` | `admin` |

`$idUser = null` means « administrator »: no owner check. Deleting a plant deletes its treatments (`ON DELETE CASCADE`). Client validation: `Views/plantes/plantes.js` (`data-plante-form="plante|traitement|filtre"`), same rules and messages as the Controller.

## 8. Known gaps in the current code

- Drones and forum have no Model / Controller / View yet (matériel, énergie and plantes are done). The dashboard already counts their tables (`DashboardController`), so it shows 0 until data exists.
- `profile.php` still builds its own CSRF token (same session key `csrf`, so it is compatible): it can be switched to `csrfField()` / `csrfCheck()`.
- Login lock-out is counted in the session (a user who deletes the cookie resets it); a real lock would need a table or column in the database.
