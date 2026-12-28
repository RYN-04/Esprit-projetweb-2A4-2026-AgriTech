-- Module Drones : métiers avancés (à importer UNE fois sur une base déjà installée).
-- Aucune donnée supprimée. Inutile après un import récent de schema.sql.
USE agritech;

ALTER TABLE Drone
  ADD COLUMN types_mission  VARCHAR(100)  NOT NULL DEFAULT 'Surveillance,Cartographie,Pulvérisation',
  ADD COLUMN surface_max_ha DECIMAL(7,2)  NOT NULL DEFAULT 100,
  ADD COLUMN seuil_revision INT UNSIGNED  NOT NULL DEFAULT 5 COMMENT 'missions terminées avant révision',
  ADD COLUMN vols_revision  INT UNSIGNED  NOT NULL DEFAULT 0 COMMENT 'missions terminées à la dernière révision',
  ADD COLUMN date_revision  DATE          NULL;

ALTER TABLE MissionDrone
  ADD COLUMN type_mission  VARCHAR(30)   NOT NULL DEFAULT 'Surveillance',
  ADD COLUMN polygone      TEXT          NULL COMMENT 'JSON [[lat,lng],...]',
  ADD COLUMN surface_ha    DECIMAL(8,2)  NULL,
  ADD COLUMN duree_min     INT UNSIGNED  NULL,
  ADD COLUMN latitude      DECIMAL(9,6)  NULL,
  ADD COLUMN longitude     DECIMAL(9,6)  NULL,
  ADD COLUMN meteo_avis    VARCHAR(30)   NULL,
  ADD COLUMN meteo_resume  VARCHAR(255)  NULL,
  ADD COLUMN code_qr       CHAR(16)      NULL,
  ADD COLUMN id_plante     INT UNSIGNED  NULL,
  ADD COLUMN id_traitement INT UNSIGNED  NULL,
  ADD CONSTRAINT fk_mission_plante FOREIGN KEY (id_plante) REFERENCES Plante (id_plante) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT fk_mission_traitement FOREIGN KEY (id_traitement) REFERENCES Traitement (id_traitement) ON DELETE SET NULL ON UPDATE CASCADE;

UPDATE MissionDrone SET code_qr = LEFT(SHA2(CONCAT(RAND(), UUID(), id_mission), 256), 16) WHERE code_qr IS NULL;
-- Les missions déjà terminées ne déclenchent pas de révision immédiate
UPDATE Drone d SET d.vols_revision = (SELECT COUNT(*) FROM MissionDrone m WHERE m.id_drone = d.id_drone AND m.statut = 'Terminée');
UPDATE Drone SET types_mission = 'Pulvérisation' WHERE modele LIKE '%Agras%';
UPDATE MissionDrone m JOIN Drone d ON d.id_drone = m.id_drone SET m.type_mission = 'Pulvérisation' WHERE d.types_mission = 'Pulvérisation';
