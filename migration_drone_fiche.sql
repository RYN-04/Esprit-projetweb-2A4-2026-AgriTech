-- Module Drones : photo, type d'usage et description. A importer UNE fois sur une base existante.
USE agritech;
SET NAMES utf8mb4;

ALTER TABLE Drone
  ADD COLUMN type_usage  VARCHAR(30)  NOT NULL DEFAULT 'Surveillance',
  ADD COLUMN description TEXT         NULL,
  ADD COLUMN photo       VARCHAR(100) NULL;

-- Les drones qui ne font que de la pulverisation prennent cet usage
UPDATE Drone SET type_usage = 'Pulvérisation' WHERE types_mission = 'Pulvérisation';
