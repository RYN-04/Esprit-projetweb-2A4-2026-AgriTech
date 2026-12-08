-- Module Drones : synchronise une fois l'etat des drones avec les missions deja existantes.
-- (Apres cela, le code PHP maintient l'etat automatiquement.) Aucune donnee supprimee.
USE agritech;

UPDATE Drone d
SET d.etat = IF(EXISTS (SELECT 1 FROM MissionDrone m WHERE m.id_drone = d.id_drone AND m.statut = 'En cours'),
                'En mission', 'Disponible')
WHERE d.etat IN ('Disponible', 'En mission');
