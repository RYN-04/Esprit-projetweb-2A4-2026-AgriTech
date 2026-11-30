# How to test the Matériel module manually

Step-by-step guide for every feature of the Matériel module (`CategorieMateriel` ⟶ `Materiel`).
Each test gives the **steps** and the **expected result**. The short checklist version is in [`tests-materiel.md`](tests-materiel.md); the business rules (RM1–RM8) are explained in [`../ROADMAP.md`](../ROADMAP.md) §2.

---

## 0. Setup (once)

### 0.1 Database
1. Start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Fresh database: in phpMyAdmin → **Import** → `schema.sql`, then `seed.sql`.
   Existing database: import only `migration_materiel.sql` (and any other `migration_*.sql` you have not imported yet).
3. Check in phpMyAdmin: table `CategorieMateriel` has a `description` column, table `Materiel` has a `date_acquisition` column.

### 0.2 Accounts
| Account | How to get it |
|---|---|
| **Admin** | `admin@agritech.tn` / `Admin1234` (from `seed.sql`) |
| **Farmer A** and **Farmer B** | `sami@agritech.tn` and `leila@agritech.tn` / `Farmer1234` (from `seed.sql`, already have equipment). `karim@agritech.tn` is an **inactive** farmer (login refused). Other accounts: admin → **Utilisateurs** → **+ Ajouter un utilisateur** (sign-up via `register.php` needs a webcam for Face ID). |

Tip: use a normal window for the admin and a **private window** for the farmer, so both sessions stay open at the same time.

### 0.3 Tools you will need
- **Disable JavaScript** (to test the PHP validation alone) — Chrome / Edge: `F12` → `Ctrl+Shift+P` → type `Disable JavaScript` → Enter. Re-enable with `Enable JavaScript`. Keep DevTools open while JS is disabled.
- **Forge a form** — `F12` → **Elements** tab → right-click an element → **Edit as HTML** (to change an `<option value>`, delete the hidden `csrf` input, etc.), then submit the form.
- **Console** (`F12` → **Console**) — used in a few tests to send a request the UI cannot send.

### 0.4 URLs
| Page | URL |
|---|---|
| Admin — equipment | http://localhost/web/AgriTech/Views/admin/admin_materiel/materiels.php |
| Admin — categories | http://localhost/web/AgriTech/Views/admin/admin_materiel/categories.php |
| Farmer — my equipment | http://localhost/web/AgriTech/Views/materiel/materiel.php |

---

## 1. Navigation and templates

| # | Steps | Expected |
|---|---|---|
| 1.1 | As admin, open the dashboard and click **Gestion du matériel agricole** in the sidebar | Admin equipment page opens inside the Back Office layout (sidebar, top bar, olive theme). The sidebar entry is highlighted |
| 1.2 | Click the **Catégories** / **Matériel** tabs | Switch between the two admin pages |
| 1.3 | Click **Mon matériel** in the top bar | Opens the Front Office page (admins can also own equipment) |
| 1.4 | As farmer, click **Matériel agricole** in the top navbar | Front Office page with the green & gold theme, navbar and footer |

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

## 3. Back Office — all equipment (admin)

Open **Admin — equipment**.

### 3.1 List (join with category and owner)
| Steps | Expected |
|---|---|
| Look at the table | Every farmer's equipment with name, category, condition (coloured tag), purchase date (dd/mm/yyyy), owner name + email |
| Look at the counters | **Matériels (sélection)**, **En panne** (red card if > 0), **En réparation**, **Catégories** |

### 3.2 Search, filters, sort
| Steps | Expected |
|---|---|
| Type part of a name (e.g. `pompe`) → **Filtrer** | Only matching items; counters follow the filter |
| Filter **Catégorie** = Tracteurs | Only tractors |
| Filter **État** = En panne | Only broken items |
| Filter **Propriétaire** = Farmer A | Only A's items (list contains only users who own equipment) |
| Combine several filters | All filters apply together |
| Click a column header (Matériel, Catégorie, État, Acquis le, Propriétaire) | Sorted ascending, arrow ▲; click again → descending ▼. Filters are kept. **État** sorts by condition (Neuf → Bon état → Usé → En réparation → En panne), not alphabetically |
| **Trier par** → « État (en panne d'abord) » | Broken equipment first |
| **Réinitialiser** | Back to the full list |

### 3.3 Add equipment for a farmer
| Steps | Expected |
|---|---|
| Owner = Farmer A, name `Semoir Kuhn`, category, condition `Neuf`, date in the past → **Ajouter** | « Matériel ajouté. », the item shows A as owner. Farmer A sees it on their own page |
| The **Propriétaire** list | Only **active** accounts |

### 3.3 bis Custom dropdown with search
The **Catégorie** and **Propriétaire** lists (add / edit forms and filter bar) are custom dropdowns: a button that opens a panel with a search field at the top and the options below. The real `<select>` stays hidden in the form (it is what is sent to PHP).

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
| Input | Expected message |
|---|---|
| Owner not chosen | « Choisissez un propriétaire valide (compte actif). » |
| Name empty / `A` / `Pompe <script>` | « …obligatoire. » / « …entre 2 et 150 caractères. » / « …caractères non autorisés. » |
| Category not chosen | « Choisissez une catégorie valide. » |
| Condition not chosen | « Choisissez un état valide. » |
| Date empty | « La date d'acquisition est obligatoire. » |
| Date in the future (type it, or remove `max` in DevTools) | « La date d'acquisition ne peut pas être dans le futur. » |
| Date `1940-01-01` | « La date d'acquisition doit être après le 01/01/1950. » |

PHP-only checks (forge with DevTools → Edit as HTML on the `<select>`):
| Forged value | Expected |
|---|---|
| A condition option changed to `<option value="Cassé">` and selected | « Choisissez un état valide. » (RM3) |
| A category option value changed to `99999` | « Choisissez une catégorie valide. » |
| An owner option value changed to an unknown id, or to an **inactif** user's id | « Choisissez un propriétaire valide (compte actif). » |

### 3.5 Edit — RM7
| Steps | Expected |
|---|---|
| **Modifier** on an item | Header shows « Propriétaire : … (ne peut pas être changé) », there is **no** owner field |
| Change condition to `En panne` → **Enregistrer** | « Matériel modifié. », the **En panne** counter increases |
| Same validation rules as 3.4 | Same messages |

### 3.6 Delete
| Steps | Expected |
|---|---|
| **Supprimer** → popup → **Supprimer** | « Matériel supprimé. » (the admin may delete any farmer's item) |

---

## 4. Front Office — my equipment (farmer)

Log in as **Farmer A** and open **Farmer — my equipment**.

### 4.1 Overview
| Steps | Expected |
|---|---|
| Look at the page | Counters **Mon matériel / En panne / En réparation** for **A's items only** |
| Have at least one item `En panne` | Red card + message « N matériel(s) en panne : pensez à planifier une réparation. » (RM8) |
| Category pills under the counters | One pill per category with the number of **A's** items in it; hover shows the description; click → list filtered on that category |
| No category exists at all (admin deleted them all) | Add form replaced by « Aucune catégorie n'est disponible pour le moment… » |

### 4.2 Add
| Steps | Expected |
|---|---|
| Fill name, category, condition, date → **Ajouter** | « Matériel ajouté. », item in the list, counters updated |
| Run all the invalid inputs of §3.4 (without the owner row) | Same messages, first with JS, then with JS disabled |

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
| **Modifier** → change values → **Enregistrer** | « Matériel modifié. » |
| Rename it to the name of another of your items in the same category | RM5 message |
| **Supprimer** → popup → **Supprimer** | « Matériel supprimé. » |

---

## 4bis. Responsive layout and usability

Use the browser's device mode: `F12` → device icon (`Ctrl+Shift+M`), then pick a phone (≈ 375 px), a tablet (≈ 768 px) and a desktop width. Test the farmer page and the two admin pages.

| Width | Steps | Expected |
|---|---|---|
| All | Scroll sideways | Never possible: the page always fits the screen width |
| Phone | Open the page | Stats in one row of 3 (admin: 2 × 2), category buttons scroll sideways, the **Ajouter du matériel** panel is folded, the list shows **one card per item** (label on the left, value on the right, Modifier / Supprimer buttons full width). Broken items have a red left edge |
| Phone | Tap the gold / green **Ajouter** button at the top | The add panel unfolds, the page scrolls to it and the first field gets the focus |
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
| Log out, open **Farmer — my equipment** | Redirected to the login page |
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
| Type `Views/admin/admin_materiel/categorie_delete.php?id=1` in the address bar (GET) | Back to the categories list, nothing deleted. Same for `materiel_delete.php` and `Views/materiel/delete.php` |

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
| Delete Farmer B from **Utilisateurs** | B's equipment is deleted too (`ON DELETE CASCADE`) |
