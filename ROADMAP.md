# ROADMAP.md — Module Matériel (task A4)

Owner: Matériel module — entities **`CategorieMateriel`** and **`Materiel`** (linked by `Materiel.id_categorie` → `CategorieMateriel.id_categorie`).
Phase 1 (CRUD, done): branch `feat/anas-crud-full`. Phase 2 (Boutique, §5–§8): branch `feat/anas-crud-new-updates`. Every batch = one commit, pushed to the branch.

## 0. What the teacher's validation requires (mail of IBN ELFEKIH Oumeima)

| # | Requirement | How the Matériel module meets it |
|---|---|---|
| 1 | CRUD of **two entities linked by a join** | `CategorieMateriel` (1) ⟶ (N) `Materiel`; every list uses `JOIN CategorieMateriel` (+ `JOIN User` in the Back Office) |
| 1 | Working in the **Back Office and the Front Office** | Back Office: full CRUD of categories + all equipment (moderation). Front Office: full CRUD of the farmer's own equipment, categories shown read-only (select, filter, stats) |
| 2 | Input validation **JavaScript and PHP**, data consistency | Every form has `Views/materiel/materiel.js` rules **and** the same rules in the Controllers (`validate…()` methods). HTML5 `required` is not counted |
| 2 | Forms inside the project templates | Front pages use `Views/includes/head|navbar|footer`; Back pages use `Views/admin/includes/head|sidebar` + footer |
| 3 | Simple **business rules** | See §2 |
| 4 | MVC, OOP, PDO, Git, Project Board | Models = entities, Controllers = prepared PDO queries, Views include the Controller; one commit per batch |

## 1. Data model (schema.sql)

```
CategorieMateriel (id_categorie PK, nom_categorie UNIQUE, description NULL)
        1
        │  ON DELETE RESTRICT  (a used category cannot be deleted)
        N
Materiel (id_materiel PK, id_user FK→User CASCADE, id_categorie FK, nom, etat, date_acquisition)
```

New columns (added for the business rules, migration file `migration_materiel.sql` for databases already installed):
- `CategorieMateriel.description` VARCHAR(255) NULL — short description of the category.
- `Materiel.date_acquisition` DATE NOT NULL — purchase date (no future date).

## 2. Business rules (règles métiers)

| Code | Rule | Checked in |
|---|---|---|
| RM1 | A category name is **unique** (case-insensitive, spaces trimmed) | JS (length) + PHP `CategorieMaterielController::validate()` + DB `UNIQUE` |
| RM2 | A category **used by equipment cannot be deleted** (message with the number of items) | PHP + FK `RESTRICT` |
| RM3 | `etat` is one of: *Neuf, Bon état, Usé, En panne, En réparation* | JS + PHP whitelist |
| RM4 | `date_acquisition` is a real date, **not in the future**, not before 1950-01-01 | JS + PHP |
| RM5 | A farmer cannot have **two items with the same name in the same category** | PHP (DB lookup) |
| RM6 | A farmer only sees / edits / deletes **their own** equipment (owner taken from the session, never from the form) | PHP (owner in every `WHERE`) |
| RM7 | Only the admin manages categories; the admin can edit/delete any equipment but cannot change its owner | PHP `requireRole('admin')` |
| RM8 | Statistics per category (join + `GROUP BY`) and an alert counter for equipment *En panne* | Controllers |

## 3. Batches (one commit + push each)

- [x] **B1 — Planning** — `ROADMAP.md`, `RULES.md` updated with the teacher's validation requirements.
  `docs(materiel): add roadmap and validation rules`
- [x] **B2 — Schema** — merge all migrations into `schema.sql` (check), add the 2 new columns, `migration_materiel.sql`, categories in `seed.sql`, `docs/diagram.md` updated.
  `feat(db): update schema with migrations and materiel columns`
- [x] **B3 — Models + Controllers** — `Models/CategorieMateriel.php`, `Models/Materiel.php`, `Controllers/CategorieMaterielController.php`, `Controllers/MaterielController.php` (CRUD, joins, filters, validation, business rules).
  `feat(materiel): add models and controllers`
- [x] **B4 — Back Office** — `Views/admin/admin_materiel/`: categories (list + add + edit + delete), all equipment (list + filters + sort + edit + delete), sidebar link.
  `feat(materiel): add back office CRUD for categories and equipment`
- [x] **B5 — Front Office** — `Views/materiel/`: my equipment (stats, filters, sort, add, edit, delete).
  `feat(materiel): add front office CRUD for farmer equipment`
- [x] **B6 — Client-side validation** — `Views/materiel/materiel.js` (same rules as PHP) on every form + CSS.
  `feat(materiel): add JS validation`
- [x] **B7 — Tests + docs** — `docs/tests-materiel.md`, browser tests (JS on / JS off / forged POST), README, ARCHITECTURE, PROJECT updated.
  `docs(materiel): add test checklist and update docs`

## 4. Files

| Layer | Files |
|---|---|
| SQL | `schema.sql`, `migration_materiel.sql`, `seed.sql` |
| Models | `Models/CategorieMateriel.php`, `Models/Materiel.php` |
| Controllers | `Controllers/CategorieMaterielController.php`, `Controllers/MaterielController.php` |
| Back Office | `Views/admin/admin_materiel/{categories,categorie_edit,categorie_delete,materiels,materiel_edit,materiel_delete}.php`, `includes/{init,topbar}.php` |
| Front Office | `Views/materiel/{materiel,edit,delete}.php`, `includes/{init,helpers,form}.php`, `materiel.css`, `materiel.js` |
| Shared (touched, announced) | `Views/admin/includes/sidebar.php` (link to `admin_materiel/materiels.php`); phase 2: `Views/includes/navbar.php` + `Views/assets/css/style.css` (unread notifications badge) |

---

# Phase 2 — Boutique (marketplace) de matériel

Change requested after the first validation: the Matériel module becomes a **shop** between farmers.

## 5. Requirements

| # | Request | Decision |
|---|---|---|
| R1 | Remove the yellow « Ajouter » button in the Front Office | The gold header button is removed; adding stays in the « Ajouter du matériel » panel of « Mes annonces » |
| R2 | Admins do not add materials **from the Back Office** | Add form removed from the Back Office. In the Front Office an admin is a user like a farmer: publishes listings (« Mes annonces », with stock), buys, reserves and gets notifications (change requested on 01/12/2026) |
| R3 | Shop: buy or reserve, depending on the material | Each listing has a **price**, a **stock** and a **mode**: `vente` (buy only), `reservation` (reserve only) or `vente_reservation` (both) |
| R4 | « Mes matériels » + « other materials » | Front Office tabs: **Boutique** (other farmers' listings) · **Mes annonces** (my materials, CRUD) · **Mes commandes** (my purchases / reservations + orders received) · **Notifications** |
| R5 | Buying / reserving lowers the stock (number visible) | Stock shown on every card; an order removes the quantity in the same SQL transaction |
| R6 | Notification when the stock is low and when it reaches 0 | Owner notified « stock bas » when stock ≤ alert threshold, « rupture de stock » at 0, and « nouvelle commande » for each order. Unread badge on the « Matériel agricole » navbar link |
| R7 | Back Office changes | Admin: listings (moderation, price / stock / mode), categories, **all orders** (filters, cancel a reservation), shop statistics |

## 6. Data model changes

```
CategorieMateriel 1 ── N Materiel 1 ── N CommandeMateriel N ── 1 User (acheteur)
                         │  + prix, quantite (stock), mode_offre, seuil_alerte
                         └── 0..N NotificationMateriel N ── 1 User (destinataire)
```

- `Materiel` + `prix` DECIMAL(10,2) (> 0), `quantite` INT UNSIGNED (stock, 0–9999), `mode_offre` ENUM('vente','reservation','vente_reservation'), `seuil_alerte` INT UNSIGNED (low-stock threshold, default 2).
- **`CommandeMateriel`** (new): `id_commande`, `id_materiel` FK, `id_user` FK (buyer), `type_commande` ENUM('achat','reservation'), `quantite`, `prix_unitaire` (price copied at order time), `date_commande`, `date_reservation` (reservation only), `statut` ENUM('confirmee','en_cours','annulee').
- **`NotificationMateriel`** (new): `id_notification`, `id_user` FK (recipient), `id_materiel` FK NULL, `type` ENUM('commande','stock_bas','rupture','annulation'), `message`, `lu`, `date_notif`.
- `migration_boutique.sql` for databases already installed; `schema.sql`, `seed.sql`, `docs/diagram.md` updated.

## 7. New business rules

| Code | Rule | Checked in |
|---|---|---|
| RM9 | Price > 0 (max 9 999 999,99), stock integer 0–9 999, alert threshold 0–999, mode in the whitelist | JS + PHP |
| RM10 | Nobody (farmer or admin) can buy or reserve **their own** material; own listings are not shown in the shop | PHP |
| RM11 | Buy only if the mode allows `vente`; reserve only if it allows `reservation` | JS (buttons shown) + PHP |
| RM12 | Quantity: integer ≥ 1 and ≤ current stock; the stock is decreased **atomically** (`UPDATE … WHERE quantite >= :q` in a transaction), so two buyers can never oversell | PHP + SQL |
| RM13 | Material *En panne* or *En réparation*, or stock 0, cannot be ordered (shown « Indisponible ») | PHP + view |
| RM14 | Reservation date: today to today + 90 days | JS + PHP |
| RM15 | Notifications to the owner: each order; « stock bas » when the stock goes from above to ≤ threshold; « rupture » when it reaches 0 | PHP (same transaction) |
| RM16 | The buyer can cancel a reservation `en_cours` or `confirmee` whose date is not passed → stock restored, owner notified. Purchases are final. Admin can cancel any active reservation | PHP |
| RM19 | Reservation life cycle — the **seller** answers in « Commandes reçues »: **Accepter** (`en_cours` → `confirmee`, only while the date is not passed) or **Refuser** (`en_cours` → `refusee`, stock restored). The buyer is notified (`confirmation` / `refus`) | PHP (seller in the SQL `WHERE`, transaction) |
| RM20 | From the reservation date on, the seller marks an accepted reservation **Rendu** (`confirmee` → `terminee`, stock restored, buyer notified `retour`). A listing with a reservation `en_cours` or `confirmee` cannot be deleted (RM17) | PHP |
| RM17 | A material with reservations `en_cours` cannot be deleted | PHP |
| RM18 | No add form in the Back Office: the admin moderates there and publishes from the Front Office like any user (R2). The owner of a new listing must be an active account | Views + PHP |
| RM21 | Every listing has a QR code with its details and a random secret code (`Materiel.code_qr`); any logged-in user can see it (shop, order page, « Mes annonces ») | PHP |
| RM22 | Only the owner of the listing and the admin can download the QR code as a PNG image | PHP |
| RM23 | A PDF contract exists for a purchase, and for a reservation once the seller has accepted it; only the buyer, the seller and the admin can download it | PHP |
| RM24 | Verification of a QR code: valid, real but different details, cancelled / refused deal, or fake. A contract whose amount, quantity, type or date differs from the database is fake | JS (reading) + PHP |
| RM25 | A listing with at least one contract (purchase, accepted or finished reservation) cannot be deleted, by its owner or the admin: its orders would be deleted and genuine contracts reported as fake. To withdraw it, archive it (RM26). For the same reason the admin cannot delete a user who has a contract as buyer or seller: archive the account instead | PHP |
| RM26 | Archiving: an archived listing (`Materiel.archive`) leaves the shop, the lists and the counters, and cannot be ordered or edited until it is restored. An archived account (`User.archive`) is disabled and hidden from the users list; once restored it stays disabled until the admin enables it. Orders and contracts are kept and stay valid | PHP |
| RM27 | Balance in points: 1 point = 1 TND, 1 € = 3 points. A top-up is a whole number of euros from 5 to 10 000, paid on Stripe (test mode only) | JS + PHP |
| RM28 | Points are credited only after reading the payment from Stripe (paid, right amount, currency and reference), and only once per top-up | PHP + SQL lock |
| RM29 | An order must be covered by the balance; the balance can never be negative. If the seller changed the price meanwhile, the buyer must confirm again | JS + PHP + SQL |
| RM30 | A purchase pays the seller at once; a reservation holds the points and pays the seller when the material is returned. AgriTech keeps 5 % | PHP (transaction) |
| RM31 | A refused or cancelled reservation gives all the held points back. A reservation the seller never answered can be cancelled even after its date. Orders older than the balance move no points | PHP (transaction) |
| RM32 | An account with a history of points, or with a reservation holding points, cannot be deleted: archive it | PHP |

## 8. Batches (one commit + push each)

- [x] **S1 — Roadmap** — this section.
  `docs(materiel): add shop roadmap`
- [x] **S2 — Database** — `schema.sql`, `migration_boutique.sql`, `seed.sql` (prices, stocks, orders, notifications; admin owns no material), `docs/diagram.md`.
  `feat(db): add shop tables and columns for materiel`
- [x] **S3 — Models + Controllers** — `Materiel` (new fields), `CommandeMateriel`, `NotificationMateriel` Models; `MaterielController` (validation, shop listing, no add for admin), `CommandeMaterielController` (order, cancel, lists, stock transaction), `NotificationMaterielController`.
  `feat(materiel): add order and notification logic`
- [x] **S4 — Front Office** — tabs; `materiel.php` = Boutique (cards, filters, sort by price); `commander.php` (buy / reserve form); `mes_materiels.php` (my listings CRUD, no gold button); `commandes.php` + `annuler.php`; `notifications.php`; navbar badge.
  `feat(materiel): add front office shop, orders and notifications`
- [x] **S5 — Back Office** — no add form; listing columns price / stock / mode; edit with new fields; `commandes.php` (all orders, filters, cancel reservation); shop stats.
  `feat(materiel): back office orders and listings moderation`
- [x] **S6 — Validation JS + tests** — `materiel.js` rules for the new fields and the order form; browser tests (JS on / off, forged POST, overselling, own material, admin).
  `feat(materiel): validate shop forms`
- [x] **S7 — Docs** — README, ARCHITECTURE, PROJECT, `docs/tests-materiel.md`, `docs/guide-tests-materiel.md`.
  `docs(materiel): document the shop`
- [x] **S8 — QR codes, contracts, archiving** — `QrMaterielController`, QR generator without library, PNG export, PDF contracts, `verifier.php` (jsQR 1.4.0, Apache 2.0, in `Views/assets/vendor/jsqr`), archiving instead of deletion when there are contracts (RM21–RM26); `migration_qr_contrats.sql`, `seed.sql` and docs updated.
- [x] **S9 — Balance and Stripe** — `StripeController`, `SoldeController`, « Mon solde », top-up, webhook, admin « Paiements » (RM27–RM32); `migration_solde.sql`, `seed.sql`, `docs/stripe.md`.
