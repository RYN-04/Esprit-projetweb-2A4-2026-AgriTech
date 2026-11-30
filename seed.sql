-- AgriTech — donnees de test (a importer APRES schema.sql)
-- Compte admin :  admin@agritech.tn  /  Admin1234
USE agritech;

INSERT INTO User (nom, prenom, email, password, role, statut)
VALUES ('Admin', 'Test', 'admin@agritech.tn',
        '$2y$10$3n4FkoH3NuCmod3MrHC1WO2HTD4AnnnGfjKjxWiUGTtAD5uWukU1q',
        'admin', 'actif');

-- ---------------------------------------------------------------
-- Module Energie : donnees de reference (categories + sources)
-- ---------------------------------------------------------------
INSERT INTO Categorie_Energie (nom_categorie) VALUES ('Durable'), ('Non durable');

-- id_user reste NULL : sources creees par l'admin = partagees avec tous les agriculteurs
INSERT INTO Energie (id_categorie, nom_energie, type) VALUES
  ((SELECT id_categorie FROM Categorie_Energie WHERE nom_categorie = 'Durable'),     'Solaire',               'Électrique'),
  ((SELECT id_categorie FROM Categorie_Energie WHERE nom_categorie = 'Durable'),     'Éolien',                'Électrique'),
  ((SELECT id_categorie FROM Categorie_Energie WHERE nom_categorie = 'Durable'),     'Biomasse',              'Thermique'),
  ((SELECT id_categorie FROM Categorie_Energie WHERE nom_categorie = 'Durable'),     'Hydraulique',           'Électrique'),
  ((SELECT id_categorie FROM Categorie_Energie WHERE nom_categorie = 'Non durable'), 'Gasoil',                'Carburant'),
  ((SELECT id_categorie FROM Categorie_Energie WHERE nom_categorie = 'Non durable'), 'Essence',               'Carburant'),
  ((SELECT id_categorie FROM Categorie_Energie WHERE nom_categorie = 'Non durable'), 'Gaz butane',            'Thermique'),
  ((SELECT id_categorie FROM Categorie_Energie WHERE nom_categorie = 'Non durable'), 'Électricité du réseau', 'Électrique');
