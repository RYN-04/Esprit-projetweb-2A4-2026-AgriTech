-- AgriTech — migration pour une base DEJA installee (ne supprime aucune donnee)
-- Module Materiel : description d'une categorie + date d'acquisition d'un materiel.
-- A importer une seule fois dans phpMyAdmin (base agritech).
USE agritech;

-- 1) Description optionnelle d'une categorie
ALTER TABLE CategorieMateriel
  ADD COLUMN description VARCHAR(255) NULL COMMENT 'optional short description'
  AFTER nom_categorie;

-- 2) Date d'acquisition : les lignes deja presentes recoivent la date du jour (a corriger si besoin),
--    puis la colonne devient obligatoire.
ALTER TABLE Materiel
  ADD COLUMN date_acquisition DATE NULL AFTER etat;

UPDATE Materiel SET date_acquisition = CURDATE() WHERE date_acquisition IS NULL;

ALTER TABLE Materiel
  MODIFY date_acquisition DATE NOT NULL COMMENT 'purchase date, not in the future (checked in PHP + JS)',
  MODIFY etat VARCHAR(50) NOT NULL COMMENT 'Neuf | Bon état | Usé | En panne | En réparation (checked in PHP + JS)';
