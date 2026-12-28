# 🌱 AgriTech

Farm management web application in **PHP (MVC architecture)**, with a **Front Office** for farmers and a **Back Office** for administrators.

> University project — Esprit School of Engineering — _[course / year]_
> Group: _[group name]_

## 📋 Table of contents
1. [Features](#-features)
2. [Technologies](#-technologies)
3. [Architecture](#-architecture)
4. [Installation](#-installation)
5. [Configuration](#️-configuration)
6. [Running](#️-running)
7. [Test accounts](#-test-accounts)
8. [Security](#-security)
9. [Teamwork](#-teamwork)
10. [Team](#-team)

## ✨ Features

> Status: the interface shells (home, login, sign-up, admin dashboard) are in place; the modules below are being developed by each team member.

### Front Office (farmer — green & gold theme)
- 🚁 **Drones agricoles**: drones and missions, weather advice (Open-Meteo), parcel drawing on a map (Leaflet), calendar without double booking, statistics, PDF report with QR code, maintenance alerts, drone recommendation, link with plant treatments (rules: `docs/drones.md`; existing database: import `migration_drone_avance.sql`)
- 🚜 **Matériel agricole — shop between farmers**: each farmer publishes listings (price, stock, mode: sale / reservation / both, low-stock threshold) and buys or reserves the other farmers' equipment. An order lowers the stock in a transaction (no overselling); a reservation waits for the seller, who accepts or refuses it and marks the material as returned after the date (refused, cancelled and returned reservations give the stock back). The owner is notified of each order, of low stock and of out-of-stock (badge on the navbar). Tabs: Boutique · Mes annonces · Mes commandes · Notifications Each listing has a **QR code** (PNG download for its owner and the admin), each purchase or accepted reservation has a **PDF contract** with a QR code, and « Vérifier un QR code » (camera, picture or typed code) tells whether a listing or a contract is real, cancelled or fake. A listing or an account that has contracts cannot be deleted: it is **archived** and can be restored.
- 💳 **Balance in points (Stripe, test mode)**: users top up by card (1 € = 3 points, 1 point = 1 TND) and pay purchases and reservations with their points. A purchase pays the seller at once; a reservation holds the points, refunds them if it is refused or cancelled, and pays the seller when the material is returned (5 % commission). Setup: [`docs/stripe.md`](docs/stripe.md)
- ⚡ **Énergie**: energy production and consumption tracking (quantity in kWh, filters, totals; each farmer sees only their own records and can add their own energy sources)
- 💬 **Forum agricole**: publications (with image) and comments
- 🌿 **Plantes et traitements**: grown plants and treatment tracking
- 👤 Sign-up, login, profile, password change

### Back Office (administrator — olive, sage & beige theme)
- 📊 Dashboard
- 👥 **Complete user management**: CRUD, roles, search/filter, access control
- **Matériel**: equipment categories CRUD (a used category cannot be deleted), moderation of all listings (search, filters, sort, edit, delete — no add form in the Back Office; an admin publishes, buys and reserves from the Front Office like a farmer), all orders (filters, cancel a running reservation) and shop figures; **export of the listings, categories and orders to PDF and Excel (.xlsx)** with the current filters and sort
- Module administration: drones, matériel, énergie (shared energy sources; categories are fixed: Durable / Non durable), forum (moderation), plantes

### Cross-cutting
- Role management and per-role authorization — two roles (details: [`PROJECT.md`](PROJECT.md) §6):
  - `agriculteur` (farmer): default role at sign-up, uses the Front Office modules with their own data
  - `admin` (administrator): Back Office, user management, module administration — assigned only by another admin
- Account status `actif` / `inactif` (a disabled account cannot log in)
- Secure sessions
- Input validation on the client (JavaScript) and server (PHP)

## 🛠 Technologies

| | |
|---|---|
| Language | PHP 8+ |
| Database | MySQL / MariaDB (PDO) |
| Front | HTML5, CSS3, JavaScript |
| Local server | XAMPP (Apache + MySQL) |
| Versioning | Git, GitHub, GitHub Project Board |

## 🏗 Architecture

MVC (Esprit workshop style, no framework): **Models** are entity classes, **Controllers** run the PDO queries, **Views** are the pages, which include their Controller.

```
index.php  config.php  schema.sql
Models/  Controllers/
Views/  includes/  admin/  assets/  login.php  register.php  <module>/
```

- Details: [`ARCHITECTURE.md`](ARCHITECTURE.md) (folders, includes)
- Database diagram: [`docs/diagram.md`](docs/diagram.md) — image: [`docs/images/database.png`](docs/images/database.png)
- Context and scope: [`PROJECT.md`](PROJECT.md)

## 🚀 Installation

### Prerequisites
- XAMPP with PHP ≥ 8.0 (extensions `pdo_mysql`, `mbstring`, `fileinfo` — enabled by default)
- Git

### Steps

1. Clone the repository into XAMPP's `htdocs/web/` folder:
   ```bash
   cd C:/xampp/htdocs/web
   git clone https://github.com/<organization-or-user>/<repository-name>.git AgriTech
   ```
2. Start **Apache** and **MySQL** from the XAMPP Control Panel.
3. Create the database: in phpMyAdmin (http://localhost/phpmyadmin) open the **Import** tab and import `schema.sql`. That is the only file to import: it creates the `agritech` database, all the tables, the [test accounts](#-test-accounts) and the sample data. ⚠️ It **erases** an existing `agritech` database.
   Command-line alternative:
   ```bash
   C:/xampp/mysql/bin/mysql -u root < schema.sql
   ```
   `schema.sql` already contains every migration. **Want to keep the data of a database installed before a module was added?** Import only the missing migration(s) once instead of re-running `schema.sql` (no data is deleted):
   - `migration_energie.sql` — `Production_Consommation.quantite`, `Energie.id_user`
   - `migration_energie_categories.sql` — notification type `energie` (import after `migration_boutique.sql`)
   - `migration_photo_demande.sql` — `User.photo`, table `DemandeFermeture`
   - `migration_face_id.sql` — `User.face_descriptor`
   - `migration_materiel.sql` — `CategorieMateriel.description`, `Materiel.date_acquisition`
   - `migration_reservations.sql` — reservation life cycle (statuses `refusee`, `terminee`; notifications `confirmation`, `refus`, `retour`) — import after `migration_boutique.sql`
   - `migration_qr_contrats.sql` — QR codes: `Materiel.code_qr`, `CommandeMateriel.code_qr`; archiving: `Materiel.archive`, `User.archive` (import after `migration_reservations.sql`)
   - `migration_solde.sql` — balance in points: `User.solde`, `CommandeMateriel.paiement` / `commission`, tables `RechargeStripe`, `MouvementSolde` (import after `migration_qr_contrats.sql`)
   - `migration_boutique.sql` — shop: `Materiel.prix / quantite / mode_offre / seuil_alerte`, tables `CommandeMateriel`, `NotificationMateriel` (import after `migration_materiel.sql`)

## ⚙️ Configuration

The database connection is in [`config.php`](config.php) (`config::getConnexion()`). Default values match a fresh XAMPP install:

| Setting | Value |
|---|---|
| Host | `localhost` |
| Database | `agritech` |
| User | `root` |
| Password | _(empty)_ |

If your MySQL setup differs, edit these values locally and do not commit them.

**Stripe** (card top-ups): the test key is in `stripe.php`, shared by the whole team, so there is nothing to configure. This repository is public: only ever put a **test** key there (`sk_test_…`), never a live one — see [`docs/stripe.md`](docs/stripe.md).

## ▶️ Running

| Interface | URL |
|---|---|
| Front Office (home) | http://localhost/web/AgriTech/ |
| Login | http://localhost/web/AgriTech/Views/login.php |
| Sign-up | http://localhost/web/AgriTech/Views/register.php |
| Back Office (dashboard) | http://localhost/web/AgriTech/Views/admin/dashboard.php |
| Matériel — shop (farmer) | http://localhost/web/AgriTech/Views/materiel/materiel.php |
| Matériel — verify a QR code | http://localhost/web/AgriTech/Views/materiel/verifier.php |
| Matériel (admin) | http://localhost/web/AgriTech/Views/admin/admin_materiel/materiels.php |

## 🔑 Test accounts

Created by `schema.sql` (local test values only; passwords are stored hashed with `password_hash()`):

| Role | Email | Password | Notes |
|---|---|---|---|
| Admin | `admin@agritech.tn` | `Admin1234` | Back Office (moderation); in the Front Office also a shop user with 1 listing (« Chariot de récolte ») |
| Farmer | `sami@agritech.tn` | `Farmer1234` | 5 listings (1 broken, 1 out of stock because Leila reserved it), bought 2 sprayers and a tiller from Leila and a spreader from Nadia (PDF contracts), 2 unread notifications, 19 130 points (98 000 more held for a tractor); a private energy source, energy records |
| Farmer | `leila@agritech.tn` | `Farmer1234` | 5 active listings (1 under repair, 1 at its low-stock threshold) and 1 archived (« Motoculteur 7 CV »), a running reservation, 2 unread notifications, 7 387,50 points; energy records |
| Farmer (inactive) | `karim@agritech.tn` | `Farmer1234` | Status `inactif`: login is refused; has a pending account-closing request (dashboard notification) |
| Farmer (archived) | `nadia@agritech.tn` | `Farmer1234` | Archived account: login is refused; listed with the « Archivé » filter; her sale to Sami still has a valid contract |

Every module has sample data: 5 drones and 7 missions (« AgriScan 5 » has none, so it can be deleted), 6 forum posts with 7 comments (2 posts unanswered), plants and treatments, and energy records for the current month (Sami at 85 % of his monthly limit, Leila over hers).

### Reset the database

Deletes **all** data, then rebuilds the tables and the demo data above. Run from the project folder (works in PowerShell and cmd):

```powershell
C:\xampp\mysql\bin\mysql -u root -e "source schema.sql"
```

Or in phpMyAdmin: **Import** `schema.sql`.

## 🔒 Security

Required for every module (see [`RULES.md`](RULES.md) §4):

- Hashed passwords (`password_hash`)
- PDO prepared statements (SQL injection protection)
- Secure sessions (ID regeneration, timeout, HttpOnly cookies)
- Server-side role-based access control
- CSRF protection on POST forms
- Output escaping (XSS protection)
- JS + PHP validation of all inputs

## 🤝 Teamwork

- **Tasks** tracked in the repository's **GitHub Project Board**.
- **Branches**: `main` (stable) ← `develop` ← `feature/<module>`.
- **Commits**: format `type(scope): description` (e.g. `feat(users): add CRUD`).
- Integration through **Pull Requests** reviewed by another member, then merged. Step by step, with conflicts: [`docs/guide-merge.md`](docs/guide-merge.md).
- Final validation on **a single machine** per group.

## 👥 Team

| Member | Responsibility |
|---|---|
| _First Last_ | User management |
| _First Last_ | Drones |
| _First Last_ | Matériel |
| _First Last_ | Énergie |
| _First Last_ | Forum |
| _First Last_ | Plantes |

## 📄 License

Academic project — educational use.
