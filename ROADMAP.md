# ROADMAP.md — Module Matériel (task A4)

Owner: Matériel module — entities **`CategorieMateriel`** and **`Materiel`** (linked by `Materiel.id_categorie` → `CategorieMateriel.id_categorie`).
Branch: `feat/anas-crud-full` (every batch below = one commit, pushed to this branch).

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
- [ ] **B2 — Schema** — merge all migrations into `schema.sql` (check), add the 2 new columns, `migration_materiel.sql`, categories in `seed.sql`, `docs/diagram.md` updated.
  `feat(db): update schema with migrations and materiel columns`
- [ ] **B3 — Models + Controllers** — `Models/CategorieMateriel.php`, `Models/Materiel.php`, `Controllers/CategorieMaterielController.php`, `Controllers/MaterielController.php` (CRUD, joins, filters, validation, business rules).
  `feat(materiel): add models and controllers`
- [ ] **B4 — Back Office** — `Views/admin/admin_materiel/`: categories (list + add + edit + delete), all equipment (list + filters + sort + edit + delete), sidebar link.
  `feat(materiel): add back office CRUD for categories and equipment`
- [ ] **B5 — Front Office** — `Views/materiel/`: my equipment (stats, filters, sort, add, edit, delete).
  `feat(materiel): add front office CRUD for farmer equipment`
- [ ] **B6 — Client-side validation** — `Views/materiel/materiel.js` (same rules as PHP) on every form + CSS.
  `feat(materiel): add JS validation`
- [ ] **B7 — Tests + docs** — `docs/tests-materiel.md`, browser tests (JS on / JS off / forged POST), README, ARCHITECTURE, PROJECT updated.
  `docs(materiel): add test checklist and update docs`

## 4. Files

| Layer | Files |
|---|---|
| SQL | `schema.sql`, `migration_materiel.sql`, `seed.sql` |
| Models | `Models/CategorieMateriel.php`, `Models/Materiel.php` |
| Controllers | `Controllers/CategorieMaterielController.php`, `Controllers/MaterielController.php` |
| Back Office | `Views/admin/admin_materiel/{categories,categorie_edit,categorie_delete,materiels,materiel_edit,materiel_delete}.php`, `includes/{init,topbar}.php` |
| Front Office | `Views/materiel/{materiel,edit,delete}.php`, `includes/{init,helpers,form}.php`, `materiel.css`, `materiel.js` |
| Shared (touched, announced) | `Views/admin/includes/sidebar.php` (link to `admin_materiel/materiels.php`) |
