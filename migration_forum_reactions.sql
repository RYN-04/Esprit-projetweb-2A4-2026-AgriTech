-- AgriTech — migration pour une base DEJA installee (ne supprime aucune donnee)
-- Module Forum : reactions sur les publications (une reaction par utilisateur et par publication).
-- A importer une seule fois dans phpMyAdmin (base agritech).
USE agritech;

CREATE TABLE IF NOT EXISTS Reaction (
  id_publication INT UNSIGNED NOT NULL,
  id_user        INT UNSIGNED NOT NULL,
  type           VARCHAR(20)  NOT NULL COMMENT 'like | love | haha | wow | sad (checked in PHP)',
  date_reaction  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_publication, id_user),
  KEY idx_react_user (id_user),
  CONSTRAINT fk_react_pub  FOREIGN KEY (id_publication) REFERENCES Publication (id_publication) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_react_user FOREIGN KEY (id_user)        REFERENCES User (id_user)               ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;
