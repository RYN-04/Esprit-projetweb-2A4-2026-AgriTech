-- AgriTech — migration pour une base DEJA installee (ne supprime aucune donnee)
-- A importer une seule fois dans phpMyAdmin (base agritech).
USE agritech;

ALTER TABLE User
  ADD COLUMN photo VARCHAR(255) NULL COMMENT 'profile picture file name (Views/uploads/avatars/), NULL = none';

CREATE TABLE IF NOT EXISTS DemandeFermeture (
  id_demande   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_user      INT UNSIGNED NOT NULL,
  description  TEXT         NOT NULL,
  date_demande DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  statut       ENUM('en_attente','traitee') NOT NULL DEFAULT 'en_attente',
  PRIMARY KEY (id_demande),
  KEY idx_demande_user (id_user),
  CONSTRAINT fk_demande_user FOREIGN KEY (id_user) REFERENCES User (id_user) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;
