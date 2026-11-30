-- AgriTech — migration pour une base DEJA installee (ne supprime aucune donnee)
-- Module Energie : quantite (kWh) sur les productions / consommations + proprietaire des sources d'energie.
-- A importer une seule fois dans phpMyAdmin (base agritech).
USE agritech;

-- 1) Quantite : les lignes deja presentes recoivent 0.00 (a corriger); les nouvelles saisies exigent > 0 (PHP + JS).
ALTER TABLE Production_Consommation
  ADD COLUMN quantite DECIMAL(10,2) NOT NULL DEFAULT 0.00 COMMENT 'kWh, must be > 0 (checked in PHP + JS)'
  AFTER type_operation;

ALTER TABLE Production_Consommation
  ALTER COLUMN quantite DROP DEFAULT;

-- 2) Proprietaire d'une source d'energie : NULL = creee par un admin (partagee), sinon privee a cet agriculteur.
ALTER TABLE Energie
  ADD COLUMN id_user INT UNSIGNED NULL COMMENT 'NULL = source created by an admin (shared); otherwise private to this farmer'
  AFTER id_energie,
  ADD KEY idx_energie_user (id_user),
  ADD CONSTRAINT fk_energie_user FOREIGN KEY (id_user) REFERENCES User (id_user) ON DELETE SET NULL ON UPDATE CASCADE;
