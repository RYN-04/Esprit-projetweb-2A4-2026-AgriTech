# How to test the Matériel module manually

Step-by-step guide for every feature of the Matériel module (`CategorieMateriel` ⟶ `Materiel` ⟶ `CommandeMateriel`, + `NotificationMateriel`): the equipment **shop** between farmers.
Each test gives the **steps** and the **expected result**. The short checklist version is in [`tests-materiel.md`](tests-materiel.md); the business rules are explained in [`../ROADMAP.md`](../ROADMAP.md) (RM1–RM8 §2, shop RM9–RM26 §7).

> Reset the demo data before a test session: `C:\xampp\mysql\bin\mysql -u root -e "source schema.sql"` then `... -e "source seed.sql"` (see README). The seed already contains orders and notifications.

---

## 0. Setup (once)

### 0.1 Database
1. Start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Fresh database: in phpMyAdmin → **Import** → `schema.sql`, then `seed.sql`.
   Existing database: import only `migration_materiel.sql` then `migration_boutique.sql`, `migration_reservations.sql`, `migration_qr_contrats.sql` and `migration_solde.sql` (and any other `migration_*.sql` you have not imported yet).
3. Check in phpMyAdmin: `Materiel` has `date_acquisition`, `prix`, `quantite`, `mode_offre`, `seuil_alerte`, `code_qr`, `archive`; tables `CommandeMateriel` and `NotificationMateriel` exist.

### 0.2 Accounts
| Account | How to get it |
|---|---|
| **Admin** | `admin@agritech.tn` / `Admin1234` (from `seed.sql`) |
| **Farmer A** and **Farmer B** | `sami@agritech.tn` and `leila@agritech.tn` / `Farmer1234` (from `seed.sql`, already have equipment). `karim@agritech.tn` is an **inactive** farmer and `nadia@agritech.tn` an **archived** one (login refused for both). Other accounts: admin → **Utilisateurs** → **+ Ajouter un utilisateur** (sign-up via `register.php` needs a webcam for Face ID). |

Tip: use a normal window for the admin and a **private window** for the farmer, so both sessions stay open at the same time.

### 0.3 Tools you will need
- **Disable JavaScript** (to test the PHP validation alone) — Chrome / Edge: `F12` → `Ctrl+Shift+P` → type `Disable JavaScript` → Enter. Re-enable with `Enable JavaScript`. Keep DevTools open while JS is disabled.
- **Forge a form** — `F12` → **Elements** tab → right-click an element → **Edit as HTML** (to change an `<option value>`, delete the hidden `csrf` input, etc.), then submit the form.
- **Console** (`F12` → **Console**) — used in a few tests to send a request the UI cannot send.

### 0.4 URLs
| Page | URL |
|---|---|
| Admin — listings | http://localhost/web/AgriTech/Views/admin/admin_materiel/materiels.php |
| Admin — orders | http://localhost/web/AgriTech/Views/admin/admin_materiel/commandes.php |
| Admin — categories | http://localhost/web/AgriTech/Views/admin/admin_materiel/categories.php |
| Farmer — shop | http://localhost/web/AgriTech/Views/materiel/materiel.php |
| Farmer — my listings | http://localhost/web/AgriTech/Views/materiel/mes_materiels.php |
| Farmer — my orders | http://localhost/web/AgriTech/Views/materiel/commandes.php |
| Farmer — notifications | http://localhost/web/AgriTech/Views/materiel/notifications.php |
| Verify a QR code | http://localhost/web/AgriTech/Views/materiel/verifier.php |

---

## 1. Navigation and templates

| # | Steps | Expected |
|---|---|---|
| 1.1 | As admin, open the dashboard and click **Gestion du matériel agricole** in the sidebar | Admin listings page opens inside the Back Office layout (sidebar, top bar, olive theme). The sidebar entry is highlighted |
| 1.2 | Click the **Annonces** / **Commandes** / **Catégories** tabs | Switch between the three admin pages |
| 1.3 | Click **Mes annonces** / **Voir la boutique** in the top bar | Opens the Front Office: the admin has the same 6 tabs as a farmer (Boutique · Mes annonces · Mes commandes · Mon solde · Vérifier un QR code · Notifications) |
| 1.4 | As farmer, click **Matériel agricole** in the top navbar | The shop opens with the green & gold theme and the tabs **Boutique · Mes annonces · Mes commandes · Mon solde · Vérifier un QR code · Notifications** |
| 1.5 | As farmer with unread notifications | A red number on the navbar link « Matériel agricole » and on the **Notifications** tab |

---

## 2. Back Office — categories (admin)

Open **Admin — categories**.

### 2.1 List (join + counts)
| Steps | Expected |
|---|---|
| Look at the table | Each category shows name, description (or —), **Matériels** = number of items in it (all farmers), **En panne** = how many of them are broken. Empty categories are listed with 0 |
| Click a number in the **Matériels** column | Opens the equipment list filtered on that category |

### 2.1 bis Search and sort the categories
| Steps | Expected |
|---|---|
| Type `pompe` in « Rechercher une catégorie… » → **Filtrer** | Only « Irrigation » (the search also looks in the descriptions) |
| Click the **Catégorie**, **Matériels** or **En panne** column header | Sorted ascending (▲), click again → descending (▼); the search is kept |
| **Trier par** → « Plus de matériels » / « Plus de pannes » / « Nom (Z → A) » | The list is re-ordered right away; the header shows the matching arrow |
| Open `categories.php?tri=x;drop&ordre=1;--` | Normal list (A → Z), no error: unknown sort values are ignored |
| **Réinitialiser** | Back to all categories, A → Z |

### 2.2 Add a category
| Steps | Expected |
|---|---|
| Name `Semis & plantation`, description `Semoirs, planteuses` → **Ajouter** | Green message « Catégorie ajoutée. » (fades after 4 s), the category appears in the table with 0 items |
| Add a category with an empty description | Accepted, description shows — |

### 2.3 Validation — JavaScript (JS enabled)
For each row: fill the form, click **Ajouter**. The form must **not** be sent (no page reload), the error appears in red under the field.

| Input | Expected message |
|---|---|
| Name empty | « Le nom de la catégorie est obligatoire. » |
| Name `A` | « Le nom doit contenir entre 2 et 100 caractères. » |
| Name `Semis <b>` | « Le nom contient des caractères non autorisés. » |
| Description of 256+ characters (paste text, or remove `maxlength` in DevTools) | « La description doit contenir au maximum 255 caractères. » |

### 2.4 Validation — PHP (JS disabled, see §0.3)
Repeat the 4 rows of 2.3. Expected: the page **reloads**, the **same messages** appear under the fields, and the typed values are kept.

### 2.5 RM1 — unique name (PHP only)
| Steps | Expected |
|---|---|
| Add `tracteurs` (lower case) while « Tracteurs » exists | « Une catégorie porte déjà ce nom. » |
| Add `  TRACTEURS  ` (spaces around) | Same message |

### 2.6 Edit a category
| Steps | Expected |
|---|---|
| Click **Modifier** on a category | Edit page shows the current values and « N matériel(s) dans cette catégorie » |
| Change the description → **Enregistrer** | « Catégorie modifiée. », new description in the table |
| Edit without changing the name → **Enregistrer** | Accepted (a category can keep its own name) |
| Rename it to the name of **another** category | « Une catégorie porte déjà ce nom. » |
| Click **Annuler** | Back to the list, nothing changed |
| Open `categorie_edit.php?id=99999` | Back to the list with « Catégorie introuvable. » |

### 2.7 Delete a category — RM2
| Steps | Expected |
|---|---|
| Category with 0 items → **Supprimer** | A confirmation popup opens. **Annuler** → nothing happens. **Supprimer** → « Catégorie supprimée. » |
| Category with ≥ 1 item | The **Supprimer** button is greyed out; hovering shows « Utilisée par N matériel(s) » |
| Forge it: DevTools → on that button remove the `disabled` attribute → click it → confirm | Red message « Impossible de supprimer cette catégorie : du matériel l'utilise encore… », the category is still there |

---

## 3. Back Office — all listings (admin)

Open **Admin — listings**.

### 3.1 List (join with category and owner)
| Steps | Expected |
|---|---|
| Look at the table | Every farmer's listing with name, category, condition (coloured tag), **price**, **stock** (« Rupture » in red, « n en stock · bas » in orange when ≤ alert threshold), **mode**, owner name + email |
| Look at the counters | **Annonces**, **Rupture / stock bas**, **Ventes / réservations**, **Montant des commandes** (cancelled orders excluded) |
| There is **no** « Ajouter » form on this page | RM18: the Back Office is for moderation; the admin publishes from « Mes annonces » in the Front Office |

### 3.2 Search, filters, sort
| Steps | Expected |
|---|---|
| Type part of a name (e.g. `pompe`) → **Filtrer** | Only matching items; counters follow the filter |
| Filter **Catégorie** = Tracteurs | Only tractors |
| Filter **État** = En panne | Only broken items |
| Filter **Propriétaire** = Farmer A | Only A's items (list contains only users who own equipment) |
| Filter **Mode** = Réservation | Only « reservation only » listings (Faucheuse, Semoir in the seed) |
| Filter **Stock** = Rupture (0) / Stock bas (≤ seuil) / Disponible | Out-of-stock only / 1 to threshold (Pulvérisateur: 4 ≤ 4) / above the threshold |
| **Nombre en stock** min `2` – max `3` → **Filtrer** | Only listings with 2 or 3 units (same filters on « Mes annonces », for your own listings) |
| Min `5` – max `2`, or `1.5`, or `10000` | JS: « Le maximum doit être supérieur ou égal au minimum. » / « Nombre entier entre 0 et 9999. »; with JS disabled PHP simply ignores the invalid value |
| Shop: **Quantité voulue** `2` | Only listings with at least 2 units in stock |
| Combine several filters | All filters apply together |
| Click a column header (Matériel, Catégorie, État, Prix, Stock, Propriétaire) | Sorted ascending, arrow ▲; click again → descending ▼. Filters are kept. **État** sorts by condition (Neuf → Bon état → Usé → En réparation → En panne), not alphabetically |
| **Trier par** → « État (en panne d'abord) » / « Prix croissant » / « Stock (le plus bas) » | Broken first / cheapest first / out-of-stock first |
| **Réinitialiser** | Back to the full list |

### 3.3 The admin as a shop user (Front Office) — RM18
| Steps | Expected |
|---|---|
| Look for an add form in the Back Office | None (moderation only) |
| Top bar → **Mes annonces** | The admin's own listings (seed: « Chariot de récolte », 5 units) with stock, alerts and the « Mettre du matériel en vente » panel |
| Publish a listing there | « Annonce ajoutée… »; it appears in the shop for Sami and Leila, and in the Back Office list with « Test Admin » as owner |
| **Boutique** | The admin's own listings are **not** shown; Acheter / Réserver buttons on the others |
| Buy 1 « Herse rotative 3 m » from Leila | « Achat confirmé… »; Leila is notified like for any buyer |
| As Sami, buy 4 « Chariot de récolte » (5 → 1, threshold 2) | The admin gets « Commande » and « Stock bas » notifications, badge on the navbar « Matériel agricole » link |
| Open `commander.php?id=<the Chariot id>` as admin | « Ce matériel vous appartient… » (RM10: never your own listing) |

### 3.3 bis Custom dropdown with search
The **Catégorie** lists (listing forms and filter bars) and the **Propriétaire** filter are custom dropdowns: a button that opens a panel with a search field at the top and the options below. The real `<select>` stays hidden in the form (it is what is sent to PHP).

| Steps | Expected |
|---|---|
| (Optional) Create many categories to see the point: in phpMyAdmin run `INSERT INTO CategorieMateriel (nom_categorie) SELECT CONCAT('Zz test ', seq) FROM seq_1_to_100;` (MariaDB) — delete them afterwards with `DELETE FROM CategorieMateriel WHERE nom_categorie LIKE 'Zz test %';` | 100 more categories in the dropdowns |
| Click the **Catégorie** button | Panel opens under it, the cursor is already in « Rechercher une catégorie… », the current choice is in bold |
| Type `recolte` (no accent) | Only « Récolte » is listed, the matching letters are highlighted (accents and capitals are ignored) |
| Type `xyz` | « Aucun résultat » |
| Click an option | The button shows it, the panel closes |
| Keyboard: focus the button, press **↓**, type `irr`, press **↓ / ↑** to move, **Enter** | The highlighted option is chosen; Enter does **not** submit the form |
| Open the panel and press **Échap**, or click outside | Panel closes, nothing changes |
| Submit the form with no category | Red border on the button + « Choisissez une catégorie valide. » under it (JS), the button gets the focus |
| Add an item with a category chosen this way | Saved with that category |
| Filter bar: choose a category this way → **Filtrer** | List filtered on that category, the button keeps showing it |
| Disable JavaScript and reload | Normal native dropdowns, the forms still work |

### 3.4 Validation (JS, then PHP with JS disabled)
Same listing form for the farmer (« Mes annonces ») and the admin (edit). Test each row with JS, then with JS disabled.

| Input | Expected message |
|---|---|
| Name empty / `A` / `Pompe <script>` | « …obligatoire. » / « …entre 2 et 150 caractères. » / « …caractères non autorisés. » |
| Category not chosen | « Choisissez une catégorie valide. » |
| Condition not chosen | « Choisissez un état valide. » |
| Date empty | « La date d'acquisition est obligatoire. » |
| Date in the future (type it, or remove `max` in DevTools) | « La date d'acquisition ne peut pas être dans le futur. » |
| Date `1940-01-01` | « La date d'acquisition doit être après le 01/01/1950. » |
| Price empty, `0`, `-5`, `12,345`, `abc` | « Le prix doit être un nombre supérieur à 0 (2 décimales maximum). » — `1200`, `1 200,50` and `1200.5` are accepted (RM9) |
| Stock empty, `2.5`, `-1`, `10000` | « Le stock doit être un nombre entier entre 0 et 9999. » — `0` is accepted (listing shown « Rupture ») |
| « Les autres agriculteurs peuvent » not chosen | « Choisissez « Vente », « Réservation » ou « Vente et réservation ». » |
| Alert threshold empty, `-1`, `1000` | « Le seuil d'alerte doit être un nombre entier entre 0 et 999. » |

PHP-only checks (forge with DevTools → Edit as HTML on the `<select>`):
| Forged value | Expected |
|---|---|
| A condition option changed to `<option value="Cassé">` and selected | « Choisissez un état valide. » (RM3) |
| A category option value changed to `99999` | « Choisissez une catégorie valide. » |
| A mode option changed to `troc` | « Choisissez « Vente », « Réservation » ou « Vente et réservation ». » |

### 3.5 Edit — RM7
| Steps | Expected |
|---|---|
| **Modifier** on a listing | Header shows « Propriétaire : … — ne peut pas être changé », there is **no** owner field; price, stock, mode and threshold are filled in |
| Change the price to `2 150,75` and the stock to `5` → **Enregistrer** | « Annonce modifiée. », the table shows `2 150,75 TND` and « 5 en stock » |
| Same validation rules as 3.4 | Same messages |

### 3.6 Delete — RM17, RM25
| Steps | Expected |
|---|---|
| **Supprimer** on a listing without running reservation or contract → popup → **Supprimer** | « Annonce supprimée. » (its cancelled / refused orders disappear with it) |
| A listing with a contract (e.g. « Pulvérisateur porté 400 L ») | **Archiver** replaces **Supprimer** — see §4quater.4 |
| **Supprimer** on « Semoir pneumatique 4 rangs » (reserved by Leila in the seed) | « Impossible de supprimer ce matériel : des réservations sont en cours… », nothing deleted |

### 3.7 Orders (admin) — Commandes tab
| Steps | Expected |
|---|---|
| Open the **Commandes** tab | Every purchase and reservation: date (+ « pour le … » for a reservation), material + category, buyer + email, seller, type, amount (qty × unit price), status (Confirmée / En cours / Annulée, struck through) |
| Counters | **Achats**, **Réservations en cours**, **Annulées**, **Montant (hors annulées)**; the first three are links that filter the list |
| Search `semoir`, `leila` or `sami` | Matches on material, buyer **or** seller |
| Filter **Type** / **Statut**; click the **Date**, **Matériel**, **Acheteur**, **Montant**, **Statut** headers | Filtered / sorted (newest first by default) |
| **Annuler** on the Semoir reservation (only reservations « En cours » have the button) → confirm | « Réservation annulée… »; status « Annulée »; the Semoir stock goes back to 1 (Annonces tab); **Sami** (seller) and **Leila** (buyer) each get an « Annulation » notification from « L'administrateur » |

---

### 3.8 Export PDF / Excel (admin) — Annonces, Catégories, Commandes
| Steps | Expected |
|---|---|
| On each of the 3 admin pages | « EXPORTER : PDF | Excel » next to the tabs |
| Click **PDF** with no filter | Downloads `agritech-<page>-<date>.pdf` (A4 landscape): title, « Exporté le … par … », « Filtres : aucun », the table (olive header, alternating rows), a total line, « Page 1 / 1 » |
| Click **Excel** | Downloads `.xlsx` that opens in Excel / LibreOffice: same header lines, bold coloured header with a filter on each column, header row frozen, prices as numbers formatted `1 200,00 TND`, total line |
| Filter first (e.g. Annonces: Stock = Rupture, sort by price ▼; Commandes: Type = Réservation; Catégories: search `pompe`), then export | The file contains exactly the filtered list, in the same order; the header line says « Filtres : stock rupture » / « tri : prix (décroissant) » |
| Commandes export | Total = sum of the displayed orders **without** cancelled / refused ones (the file says so) |
| Long lists | The PDF continues on several pages, header repeated, « Page x / y »; text too long for a column ends with « … » |
| As a farmer, open `Views/admin/admin_materiel/export.php?quoi=annonces&format=pdf` | 403 page; logged out → login page; `quoi=users` → back to the listings page |

## 4. Front Office — my listings (farmer)

Log in as **Sami** and open **Farmer — my listings** (tab **Mes annonces**).

### 4.1 Overview
| Steps | Expected |
|---|---|
| Look at the page header | **No** gold « Ajouter » button any more (teacher request); adding is done in the « Mettre du matériel en vente » panel |
| Counters | **Annonces**, **Rupture / stock bas**, **Ventes / réservations** and **Montant des commandes** received — for **Sami's listings only** |
| A listing at 0 or an item `En panne` | Banner « n annonce en rupture de stock · n matériel en panne (non commandable) » with a **Voir** link (sorts by lowest stock) |
| Category pills under the counters | One pill per category with the number of **Sami's** items in it; click → list filtered on that category |
| No category exists at all (admin deleted them all) | Add panel shows « Aucune catégorie n'est disponible pour le moment… » |

### 4.2 Add a listing
| Steps | Expected |
|---|---|
| Fill name, category, condition, date, **price** `1 250,50`, **stock** `3`, « Les autres agriculteurs peuvent » = *Acheter ou réserver*, threshold `1` → **Publier l'annonce** | « Annonce ajoutée : elle est visible dans la boutique. »; it shows in the list and, for **Leila**, in the shop with both buttons |
| Run all the invalid inputs of §3.4 | Same messages, first with JS, then with JS disabled |

### 4.3 RM5 — no duplicate name in a category (PHP only)
| Steps | Expected |
|---|---|
| Add `Charrue 3 socs` in « Outils de travail du sol » | Added |
| Add `CHARRUE 3 SOCS` in the **same** category | « Ce propriétaire a déjà un matériel portant ce nom dans cette catégorie. » |
| Add `Charrue 3 socs` in **another** category | Accepted |
| Log in as **Farmer B** and add `Charrue 3 socs` in the first category | Accepted (the rule is per owner) |

### 4.4 Search, filters, sort
Same steps as §3.2 (no owner filter here). Only A's items ever appear. The category dropdowns are the same custom dropdowns as §3.3 bis. The category buttons above the form only show categories where the farmer has equipment.

### 4.5 Edit and delete
| Steps | Expected |
|---|---|
| **Modifier** → change values (e.g. restock: stock `0` → `4`) → **Enregistrer** | « Annonce modifiée. »; the listing is orderable again in the shop |
| Rename it to the name of another of your items in the same category | RM5 message |
| **Supprimer** → popup → **Supprimer** | « Annonce supprimée. » |
| **Supprimer** « Semoir pneumatique 4 rangs » while Leila's reservation is « En cours » | « Impossible de supprimer ce matériel : des réservations sont en cours… » (RM17) |

---

## 4ter. Front Office — the shop (buy, reserve, stock, notifications)

Seed situation: Sami's Semoir is at **0** (reserved by Leila), Leila's Pulvérisateur is at **4 = its threshold**, Leila's pump is *En réparation*.

### 4ter.1 Shop page (tab **Boutique**) — log in as **Sami**
| Steps | Expected |
|---|---|
| Open the shop | Only the **other** farmers' listings (Leila's), never Sami's own; the inactive Karim has none. Cards: category, condition, « Proposé par Leila T. », price / unité, stock badge, mode |
| Unavailable cards | Faded, with « Rupture de stock » or « Indisponible (en réparation) » instead of buttons (RM13). Available ones are listed first by default |
| Buttons | **Acheter** only if the mode allows a sale, **Réserver** only if it allows a reservation (RM11) |
| Filters: search, **Catégorie**, **Je veux** = Acheter / Réserver, **Disponible uniquement**, **Trier par** = Prix croissant… | List updates; counter « n annonces · m disponibles » |

### 4ter.2 Buy — RM10, RM12, RM15
| Steps | Expected |
|---|---|
| **Acheter** on « Pulvérisateur porté 400 L » | Order page: summary (price, seller, stock « 4 en stock · bas », mode), only the **Acheter** choice, quantity max 4, no date field, total `1 900,00 TND` |
| Type quantity `4` | The total becomes `7 600,00 TND` live |
| **Confirmer** | « Achat payé avec votre solde. Le vendeur a été prévenu. Votre contrat PDF est disponible… » in **Mes commandes**; the Pulvérisateur shows « Rupture » in the shop |
| Log in as **Leila** → **Notifications** | « Commande · Sami Ben Ali a acheté 4 × « Pulvérisateur porté 400 L ». » and « Rupture · … n'est plus disponible (0 en stock) »; red badge on the navbar and the tab |
| As Leila → **Mes commandes** → **Commandes reçues** | The sale with Sami as buyer; counters Ventes / Montant updated |

### 4ter.3 Low-stock notification
| Steps | Expected |
|---|---|
| As Leila, edit « Herse rotative 3 m »: stock `3`, threshold `2` | Saved |
| As Sami, buy **1** Herse (3 → 2) | Leila gets « Commande » **and** « Stock bas · il reste 2 « Herse rotative 3 m » (seuil d'alerte : 2) » |
| As Sami, buy 1 more (2 → 1) | Only « Commande » (the low-stock alert is sent once, when the stock crosses the threshold) |

### 4ter.4 Reserve and cancel — RM14, RM16
| Steps | Expected |
|---|---|
| As Sami, **Réserver** « Tracteur John Deere 5075E » | The **Réserver** choice is selected and the **Date de réservation** field is shown (hidden when you click **Acheter**) |
| Date empty / yesterday / in 120 days | « …obligatoire. » / « …ne peut pas être dans le passé. » / « …au maximum 90 jours à l'avance. » (JS, then PHP) |
| Date in 3 days → **Confirmer** | « Réservation envoyée : elle est en attente de l'accord du vendeur… »; status « En attente » with « pour le … »; the units are held (stock lowered); the seller gets « … demande à réserver … : acceptez ou refusez » |
| **Annuler** on that reservation → confirm | « Réservation annulée : le stock a été rendu au vendeur. »; status « Annulée »; stock back; seller gets « Annulation » |
| Purchases | Have no **Annuler** button (final) |

### 4ter.4 bis Seller answers a reservation — RM19, RM20
Seed: Leila reserved Sami's Semoir (in 7 days, « En attente »); Sami's reservation of Leila's tractor was accepted and its date is **yesterday**.

| Steps | Expected |
|---|---|
| As **Sami** → **Mes commandes** → **Commandes reçues** | Counter « Réservations à accepter : 1 » (red); the Semoir row has **Accepter** and **Refuser** |
| **Accepter** | « Réservation acceptée : l'acheteur a été prévenu. »; status « Confirmée »; next to it « Rendu possible à partir du … »; Leila gets « Réservation acceptée » (bell + Notifications) |
| Try to delete the Semoir listing | Refused: reservation still active (RM17) |
| As **Leila** → **Commandes reçues** → tractor row | Button **Rendu** (date reached) → confirm → « Matériel marqué comme rendu… »; status « Terminée (rendu) »; tractor stock 0 → 1; Sami gets « Matériel rendu » |
| As Leila, reserve 2 × Sami's Remorque; as Sami **Refuser** → confirm | Status « Refusée »; Remorque stock back to 3; Leila gets « Réservation refusée » |
| As the buyer, cancel a reservation that was **accepted** (date not passed) | Allowed: « Annulée », stock back, seller notified |
| Forged POST to `reservation_action.php`: someone else's reservation / `action=supprimer` / accept twice / « rendu » before the date / no CSRF / GET | « Commande introuvable » / « Cette action n'est plus possible… » / CSRF error / nothing happens |
| Admin → **Commandes** | Statuses En attente / Confirmée / Terminée (rendu) / Refusée / Annulée; **Annuler** only on « En attente » or « Confirmée » |

### 4ter.5 Order rules checked by PHP (forge with DevTools / Console)
| Forged request | Expected |
|---|---|
| Open `commander.php?id=<one of Sami's own ids>` as Sami | Back to the shop with « Ce matériel vous appartient… » (RM10) |
| Quantity bigger than the stock, `0`, `1.5` | « La quantité doit être un nombre entier entre 1 et n (stock disponible). » |
| `type_commande=achat` on « Faucheuse rotative » (reservation only) | « Ce matériel n'est pas en vente : il peut seulement être réservé. » (RM11) |
| Order the pump (*En réparation*) or an item at 0 | « Ce matériel n'est pas disponible pour le moment. » (RM13) |
| Add `prix_unitaire=0.01` to the POST | Ignored: the order uses the listing's price (check the amount in **Mes commandes**) |
| Two windows, same last unit, confirm in both | The first succeeds; the second is refused (« Ce matériel n'est pas disponible… », or « Le stock a changé entre-temps… » if both arrive at the same instant). The stock never goes below 0 (RM12: stock re-read on submit, row locked in a transaction) |

### 4ter.6 Notifications page
| Steps | Expected |
|---|---|
| Unread notifications | Listed first, green left border, ✓ button to mark one as read |
| Type filters **Commande / Stock bas / Rupture / Annulation** | Only that type |
| **Tout marquer comme lu** | Badge disappears from the tab and the navbar |
| **Supprimer les lues** → confirm | Read notifications removed, unread ones kept |
| « Modifier l'annonce » link on a notification | Opens the edit page of that listing |

### 4ter.7 Notification bell in the navbar
| Steps | Expected |
|---|---|
| Log in as Sami (seed: 2 unread) and open **any** page of the site (e.g. Plantes) | A bell next to the account menu with a red **2** |
| Click the bell | Dropdown with the 6 latest notifications (unread highlighted, coloured dot per type, « il y a 2 j »), « Voir toutes » and « Tout marquer comme lu » |
| Click outside, or press **Échap** | The dropdown closes |
| **Tout marquer comme lu** | You stay on the same page; the badge disappears and the dropdown says « Tout est lu » |
| Phone width | The bell stays visible next to the **Menu** button; the dropdown takes the screen width |
| Logged out | No bell |
| Forge `retour=https://evil.example` or `//evil.example` or a path with `..` on `notif_action.php` | Redirected to the notifications page, never outside the site |

---

## 4quater. QR codes, contracts and archiving — RM21 to RM26

Seed situation: 5 contracts (Sami bought from Leila ×2 and from Nadia; Sami's accepted reservation of Leila's tractor; Leila's returned reservation of Sami's Remorque). Leila's « Motoculteur 7 CV » is **archived** and so is Nadia's **account**.

### 4quater.1 QR code of a listing — RM21, RM22
| Steps | Expected |
|---|---|
| As **Sami**, click **QR code** on a card of the shop | Page with the QR code, its code (`XXXX-XXXX-XXXX-XXXX`) and the details it contains; **no** « Télécharger l'image » button. The QR code is also on the order page |
| As **Leila** → **Mes annonces** → **QR code** → **Télécharger l'image** | A PNG file is downloaded; a phone reads the details |
| As **admin** → **Annonces** → **QR code** → **Télécharger l'image** | Same PNG |
| As Sami, open `qr_export.php?id=` with the id of one of Leila's listings | 403 page |

### 4quater.2 PDF contract — RM23
| Steps | Expected |
|---|---|
| As Sami → **Mes commandes** → **Contrat** on a purchase | One-page PDF: seller, buyer, material, quantity, price, total, conditions, QR code and its code |
| As Leila → **Commandes reçues**, and as admin → **Commandes** | Same **Contrat** button |
| A reservation « En attente », « Refusée » or « Annulée » | No **Contrat** button; `contrat.php?id=…` typed by hand shows « Pas de contrat pour cette commande… » |
| The seller accepts the reservation | The **Contrat** button appears for both |
| Open the contract of two other people | « Commande introuvable. » |

### 4quater.3 Verify a QR code — RM24
| Steps | Expected |
|---|---|
| **Vérifier un QR code** → **Choisir une image** → the PNG, a photo or a screenshot of a contract | Green « Matériel valide » / « Contrat valide » with the official details |
| **Scanner avec la caméra** (on `localhost` or HTTPS only) | Same result; if the camera is refused, a clear message |
| Type the code written under the QR code | Same result |
| A picture without a QR code / an empty form | « Aucun QR code trouvé… » / « Scannez un QR code, choisissez une image ou saisissez un code. » |
| A QR code from another site, or an unknown code | Red « QR code non reconnu » / « QR code non valide » |
| A QR code made with the text of a real contract but another amount | Red « Contrat falsifié », with both values |
| Change the price of a listing, then verify its old QR code | Orange « informations différentes », with both values |
| Cancel an accepted reservation, then verify its contract | « Contrat non valable » |

### 4quater.4 Archive instead of delete — RM25, RM26
| Steps | Expected |
|---|---|
| As Leila → **Mes annonces**: « Pulvérisateur porté 400 L » → **Archiver** → confirm | « Annonce archivée… »; it leaves the list, the counters and the shop; Sami's contract is still valid; its own QR code says « Matériel retiré » |
| **Afficher** = Archivées → **Filtrer** | The Pulvérisateur and the Motoculteur, with **QR code** and **Restaurer** only |
| **Restaurer** | « Annonce restaurée… »; back in the shop. Refused if an active listing has the same name in the same category |
| As admin → **Utilisateurs**: Leila → **Archiver** → confirm | « Compte archivé… »; Leila is logged out and cannot log in, her listings leave the shop, her contracts are still valid |
| Status filter = **Archivé** → **Restaurer**, then **Activer** | The account is restored but still disabled until **Activer** is clicked; then Leila can log in |

---

## 4quinquies. Balance and Stripe — RM27 to RM32

Setup: [`stripe.md`](stripe.md). Seed balances: Sami 19 130 points (+ 98 000 held for Leila's tractor), Leila 7 387,50 points (+ 1 200 held for Sami's Semoir), admin 0.

| Steps | Expected |
|---|---|
| As **Sami** → **Mon solde** | Balance, held points, top-up form, history; the balance is also in the navbar |
| Amount `4`, `5.5` or empty → **Payer avec Stripe** | « Le montant doit être un nombre entier entre 5 et 10000 € » (JS, then PHP) |
| **50 €** → pay on Stripe with a test card | Back on **Mon solde**: « Paiement confirmé », +150 points; refresh the page: not credited again |
| Open a payment, then go back from the Stripe page | « Recharge annulée : aucun montant n'a été débité. » |
| Buy **1** « Pulvérisateur porté 400 L » (1 900) | Sami −1 900; Leila +1 805 (5 % commission); order « Payé » |
| As **admin** (0 point), order anything | « Solde insuffisant : il vous manque … points. » and a **Recharger** link with the right amount |
| As Sami → **Commandes reçues** → **Refuser** Leila's Semoir reservation | Leila gets 1 200 points back; order « Remboursé » |
| As Leila → **Commandes reçues** → tractor → **Rendu** | Leila receives 93 100 points (98 000 − 5 %) |
| As admin → **Paiements** | Euros paid, balances, held points, commissions, everybody's history with search and filter |
| As admin, try to delete a user who has a history of points | Only **Archiver** is offered |

---

## 4bis. Responsive layout and usability

Use the browser's device mode: `F12` → device icon (`Ctrl+Shift+M`), then pick a phone (≈ 375 px), a tablet (≈ 768 px) and a desktop width. Test the farmer page and the two admin pages.

| Width | Steps | Expected |
|---|---|---|
| All | Scroll sideways | Never possible: the page always fits the screen width |
| Phone | Open the page | Stats in one row of 3 (admin: 2 × 2), category buttons scroll sideways, the **Ajouter du matériel** panel is folded, the list shows **one card per item** (label on the left, value on the right, Modifier / Supprimer buttons full width). Broken items have a red left edge |
| Phone | On « Mes annonces », tap the folded **Mettre du matériel en vente** panel | The add panel unfolds |
| Phone | Shop | One product card per row, the 4 tabs in a 2 × 2 grid with the notification badge, filters in 2 columns |
| Phone | Submit the add form with errors while JS is disabled | After the reload the panel is **open** with the PHP errors visible |
| Phone | Use **Trier par** | Sorting works without the column headers (hidden on phone) |
| Tablet | Open the page | The add panel is folded; when opened its fields are in 2 columns. The list is a table, Modifier / Supprimer are icon buttons (tooltip on hover) |
| Desktop | Open the page | Add form on the left, stays visible while scrolling (sticky); filters on one row; full table with text buttons |
| All | Change **Catégorie**, **État**, **Propriétaire** or **Trier par** in the filter bar | The list updates right away (no need to click **Filtrer**; the button stays for the text search and without JS) |
| All | Click a column header | Sorted, arrow ▲ / ▼; **Trier par** shows the same order |
| All | Filters that match nothing | Empty-state box with a **Réinitialiser les filtres** button |
| Admin | Click the **En panne** / **En réparation** / **Catégories** stat cards | Opens the list filtered on that condition / the categories page |
| Admin | Type in a category description | Live counter `n / 255` under the field |
| Admin | Edit pages | « ← Retour » link at the top, title shows the item name, the owner note is shown on equipment edit |

## 5. Security tests

### 5.1 Access control
| Steps | Expected |
|---|---|
| Log out, open **Farmer — shop**, **my listings**, **my orders** or **notifications** | Redirected to the login page |
| As farmer, open **Admin — orders** | **403** page |
| As farmer, open **Admin — equipment** or **Admin — categories** | **403** page |
| As farmer, check the navbar | No « Administration » link |

### 5.2 RM6 — a farmer cannot touch another farmer's equipment
1. As **admin**, find the id of one of **Farmer B**'s items: hover its **Modifier** link, the URL ends with `?id=<number>`.
2. As **Farmer A**:

| Steps | Expected |
|---|---|
| Open `Views/materiel/edit.php?id=<B's id>` | Back to A's list with « Matériel introuvable. » |
| On one of A's own **Modifier** pages, DevTools → change the hidden `<input name="id">` to B's id → **Enregistrer** | « Matériel introuvable. », B's item unchanged (check as admin) |
| On A's list, DevTools → change the hidden `id` of a **Supprimer** form to B's id → confirm | « Matériel introuvable. », B's item still exists |
| On the add form, DevTools → add `<input name="id_user" value="<B's user id>">` → **Ajouter** | Item is created for **A** (the owner always comes from the session) |

### 5.3 CSRF and POST-only deletion
| Steps | Expected |
|---|---|
| On any add / edit form, DevTools → delete the hidden `<input name="csrf">` → submit | « Requête invalide. Rechargez la page et réessayez. », nothing saved |
| Same on a **Supprimer** form | Red « Requête invalide… » message, nothing deleted |
| Type `Views/admin/admin_materiel/categorie_delete.php?id=1` in the address bar (GET) | Back to the categories list, nothing deleted. Same for `materiel_delete.php`, `commande_annuler.php`, `Views/materiel/delete.php`, `annuler.php` and `notif_action.php` |
| Cancel **another farmer's** reservation: POST `annuler.php` with their order id | « Commande introuvable. », nothing changes (the buyer is in the SQL `WHERE`) |
| Cancel the same reservation twice | Second time: « Cette réservation ne peut plus être annulée… » |

### 5.4 Bad URL parameters
| Steps | Expected |
|---|---|
| Open `materiel.php?tri=x;drop&sens=zz&etat[]=1&id_categorie=abc` | Page displays normally, invalid values ignored, no PHP/SQL error shown |
| Search for `' OR 1=1 --` | No error, no item matches (prepared statements) |

### 5.5 XSS
| Steps | Expected |
|---|---|
| As admin, with JS disabled, try to save a category description `<script>alert(1)</script>` | Saved (descriptions are free text) but displayed as **plain text**, no alert pops up |

---

## 6. Database checks (phpMyAdmin)

| Steps | Expected |
|---|---|
| After the tests, run `SELECT m.nom, c.nom_categorie, u.email FROM Materiel m JOIN CategorieMateriel c USING (id_categorie) JOIN User u USING (id_user);` | Every item has its category and its owner, matching what the pages showed |
| Try `DELETE FROM CategorieMateriel WHERE nom_categorie = 'Tracteurs';` while a tractor exists | MySQL refuses it (foreign key `RESTRICT`) |
| Create a farmer with one listing and no order, then delete that farmer from **Utilisateurs** | The listing is deleted too (`ON DELETE CASCADE`). A user with a contract cannot be deleted (RM25) |
