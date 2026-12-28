-- Données de démonstration des drones (facultatif), à importer après schema.sql
-- ou après migration_drone_fiche.sql. Rien n'est effacé ; réimport sans doublon.
USE agritech;
SET NAMES utf8mb4;

INSERT INTO Drone (nom_drone, modele, etat, types_mission, surface_max_ha, type_usage, description)
SELECT 'Falcon 1', 'DJI Mavic 3 Multispectral', 'Disponible', 'Surveillance,Cartographie', 80, 'Surveillance', 'Falcon 1 est le drone de surveillance de la flotte. Sa caméra multispectrale aide à repérer les zones de stress des cultures avant qu’elles soient visibles à l’œil nu : manque d’eau, carence en azote ou début de maladie.
Il convient aux tournées régulières sur les oliviers, les céréales et le maraîchage. Volez de préférence en fin de matinée, par temps stable, pour comparer les images d’une semaine à l’autre.'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM Drone WHERE nom_drone = 'Falcon 1');

INSERT INTO Drone (nom_drone, modele, etat, types_mission, surface_max_ha, type_usage, description)
SELECT 'Falcon 2', 'DJI Agras T30', 'Disponible', 'Pulvérisation', 40, 'Pulvérisation', 'Falcon 2 est dédié à la pulvérisation localisée. Il traite uniquement les parcelles qui en ont besoin et évite le passage d’engins lourds sur un sol humide.
Vérifiez le vent avant chaque vol, respectez les distances autour des habitations et des points d’eau, puis rincez la cuve après la mission.'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM Drone WHERE nom_drone = 'Falcon 2');

INSERT INTO Drone (nom_drone, modele, etat, types_mission, surface_max_ha, type_usage, description)
SELECT 'Falcon 3', 'senseFly eBee X', 'Disponible', 'Cartographie,Surveillance', 200, 'Cartographie', 'Falcon 3 est une aile volante adaptée aux grandes surfaces. Il produit des cartes détaillées utiles pour mesurer les parcelles, préparer l’irrigation et suivre le drainage.
Prévoyez une zone dégagée pour le décollage et l’atterrissage.'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM Drone WHERE nom_drone = 'Falcon 3');

INSERT INTO Drone (nom_drone, modele, etat, types_mission, surface_max_ha, type_usage, description)
SELECT 'Falcon 4', 'DJI Agras T10', 'Disponible', 'Pulvérisation', 20, 'Semis', 'Falcon 4 sert au semis à la volée et à l’épandage sur les petites parcelles ou les terrains en pente.
Calibrez le débit selon la taille de la graine et faites un essai sur une bande avant de traiter toute la parcelle.'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM Drone WHERE nom_drone = 'Falcon 4');
