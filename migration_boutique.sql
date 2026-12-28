-- AgriTech — migration pour une base DEJA installee (ne supprime aucune donnee)
-- Module Materiel, phase 2 « boutique » : prix / stock / mode sur Materiel + commandes + notifications.
-- A importer une seule fois (apres migration_materiel.sql) :
--   C:\xampp\mysql\bin\mysql -u root -e "source migration_boutique.sql"   ou phpMyAdmin > Importer
USE agritech;
SET NAMES utf8mb4;

-- 1) Champs de la boutique. Le matériel déjà présent reçoit un prix de 1.00 (à corriger par son propriétaire),
--    1 unité en stock, mode « vente » et un seuil d'alerte de 2.
ALTER TABLE Materiel
  ADD COLUMN prix         DECIMAL(10,2) NOT NULL DEFAULT 1.00 COMMENT 'shop: unit price in TND, > 0' AFTER date_acquisition,
  ADD COLUMN quantite     INT UNSIGNED  NOT NULL DEFAULT 1 COMMENT 'shop: stock, lowered by each purchase / reservation' AFTER prix,
  ADD COLUMN mode_offre   ENUM('vente','reservation','vente_reservation') NOT NULL DEFAULT 'vente' COMMENT 'shop: what buyers can do' AFTER quantite,
  ADD COLUMN seuil_alerte INT UNSIGNED  NOT NULL DEFAULT 2 COMMENT 'shop: owner notified when stock <= this value' AFTER mode_offre;

ALTER TABLE Materiel ALTER COLUMN prix DROP DEFAULT;

-- 2) Commandes (achats et réservations)
CREATE TABLE IF NOT EXISTS CommandeMateriel (
  id_commande      INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_materiel      INT UNSIGNED NOT NULL,
  id_user          INT UNSIGNED NOT NULL COMMENT 'buyer',
  type_commande    ENUM('achat','reservation') NOT NULL,
  quantite         INT UNSIGNED NOT NULL,
  prix_unitaire    DECIMAL(10,2) NOT NULL COMMENT 'price copied at order time',
  date_commande    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  date_reservation DATE         NULL COMMENT 'reservation only: date the material is booked for',
  statut           ENUM('confirmee','en_cours','annulee') NOT NULL COMMENT 'achat = confirmee; reservation = en_cours, then annulee if cancelled',
  PRIMARY KEY (id_commande),
  KEY idx_commande_materiel (id_materiel),
  KEY idx_commande_user (id_user),
  CONSTRAINT fk_commande_materiel FOREIGN KEY (id_materiel) REFERENCES Materiel (id_materiel) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_commande_user     FOREIGN KEY (id_user)     REFERENCES User (id_user)         ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 3) Notifications du propriétaire
CREATE TABLE IF NOT EXISTS NotificationMateriel (
  id_notification INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_user         INT UNSIGNED NOT NULL COMMENT 'recipient',
  id_materiel     INT UNSIGNED NULL,
  type            ENUM('commande','stock_bas','rupture','annulation') NOT NULL,
  message         VARCHAR(255) NOT NULL,
  lu              TINYINT(1)   NOT NULL DEFAULT 0,
  date_notif      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_notification),
  KEY idx_notif_user (id_user, lu),
  CONSTRAINT fk_notif_user     FOREIGN KEY (id_user)     REFERENCES User (id_user)         ON DELETE CASCADE  ON UPDATE CASCADE,
  CONSTRAINT fk_notif_materiel FOREIGN KEY (id_materiel) REFERENCES Materiel (id_materiel) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;
