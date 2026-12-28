-- Limite mensuelle de consommation (a importer une fois dans phpMyAdmin)
USE agritech;

CREATE TABLE IF NOT EXISTS Limite_Energie (
  id_user INT UNSIGNED NOT NULL,
  limite  DECIMAL(10,2) NOT NULL COMMENT 'kWh de consommation par mois',
  PRIMARY KEY (id_user),
  CONSTRAINT fk_limite_user FOREIGN KEY (id_user) REFERENCES User (id_user) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;
