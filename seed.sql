-- AgriTech — données de test (à importer APRÈS schema.sql)
--
-- Repartir de zéro (efface toutes les données) :
--   phpMyAdmin : Importer schema.sql, puis seed.sql
--   ou en ligne de commande (PowerShell ou cmd), depuis le dossier du projet :
--     C:\xampp\mysql\bin\mysql -u root -e "source schema.sql"
--     C:\xampp\mysql\bin\mysql -u root -e "source seed.sql"
--
-- Comptes de test (mots de passe hachés avec password_hash, jamais en clair dans la base) :
--   Admin        admin@agritech.tn   / Admin1234
--   Agriculteur  sami@agritech.tn    / Farmer1234
--   Agriculteur  leila@agritech.tn   / Farmer1234
--   Agriculteur  karim@agritech.tn   / Farmer1234   (compte INACTIF : connexion refusée)
--
-- Seules les tables des modules déjà codés reçoivent des données (utilisateurs, matériel, énergie, plantes).
-- Drones et forum : chaque responsable ajoute ses propres lignes de test ici.
USE agritech;
SET NAMES utf8mb4; -- accents corrects même depuis la ligne de commande Windows

-- ---------------------------------------------------------------
-- Utilisateurs
-- ---------------------------------------------------------------
INSERT INTO User (nom, prenom, email, password, role, statut) VALUES
  ('Admin',    'Test',  'admin@agritech.tn', '$2y$10$3n4FkoH3NuCmod3MrHC1WO2HTD4AnnnGfjKjxWiUGTtAD5uWukU1q', 'admin',       'actif'),
  ('Ben Ali',  'Sami',  'sami@agritech.tn',  '$2y$10$esi37NA.ka5CsQYQ.JvLB.Whts3KiYbSN79Q6xTohwNT9byb4FPl6', 'agriculteur', 'actif'),
  ('Trabelsi', 'Leila', 'leila@agritech.tn', '$2y$10$esi37NA.ka5CsQYQ.JvLB.Whts3KiYbSN79Q6xTohwNT9byb4FPl6', 'agriculteur', 'actif'),
  ('Jlassi',   'Karim', 'karim@agritech.tn', '$2y$10$esi37NA.ka5CsQYQ.JvLB.Whts3KiYbSN79Q6xTohwNT9byb4FPl6', 'agriculteur', 'inactif');

-- Une demande de fermeture de compte en attente (notification sur le tableau de bord admin)
INSERT INTO DemandeFermeture (id_user, description, date_demande, statut) VALUES
  ((SELECT id_user FROM User WHERE email = 'karim@agritech.tn'),
   'J''arrête mon activité agricole à la fin de la saison, merci de fermer mon compte.',
   '2026-11-20 09:30:00', 'en_attente');

-- ---------------------------------------------------------------
-- Module Matériel : catégories (gérées par l'admin) + matériel des agriculteurs
-- États autorisés : Neuf, Bon état, Usé, En panne, En réparation (MaterielController::ETATS)
-- ---------------------------------------------------------------
INSERT INTO CategorieMateriel (nom_categorie, description) VALUES
  ('Tracteurs',                'Tracteurs et engins de traction'),
  ('Outils de travail du sol', 'Charrues, herses, cultivateurs'),
  ('Irrigation',               'Pompes, goutte-à-goutte, arroseurs'),
  ('Récolte',                  'Moissonneuses, ramasseuses, faucheuses'),
  ('Semis et plantation',      'Semoirs, planteuses, repiqueuses'),
  ('Traitement des cultures',  'Pulvérisateurs, épandeurs'),
  ('Transport',                'Remorques, bennes, chariots'),
  ('Petit outillage',          'Outils manuels et petit matériel');
-- « Petit outillage » reste sans matériel : c'est la catégorie qu'on peut supprimer pendant la démo.

INSERT INTO Materiel (id_user, id_categorie, nom, etat, date_acquisition)
SELECT u.id_user, c.id_categorie, d.nom, d.etat, d.date_acquisition
FROM (
  SELECT 'sami@agritech.tn'  AS email, 'Tracteurs'                AS cat, 'Tracteur Massey Ferguson 290'  AS nom, 'En panne'      AS etat, '2015-04-20' AS date_acquisition
  UNION ALL SELECT 'sami@agritech.tn',  'Outils de travail du sol', 'Charrue réversible 3 socs',      'Bon état',      '2022-09-12'
  UNION ALL SELECT 'sami@agritech.tn',  'Irrigation',               'Goutte-à-goutte 1 ha',           'Neuf',          '2025-03-10'
  UNION ALL SELECT 'sami@agritech.tn',  'Semis et plantation',      'Semoir pneumatique 4 rangs',     'Usé',           '2018-02-05'
  UNION ALL SELECT 'sami@agritech.tn',  'Transport',                'Remorque agricole 6 t',          'Bon état',      '2020-07-18'
  UNION ALL SELECT 'leila@agritech.tn', 'Irrigation',               'Pompe solaire 2 kW',             'En réparation', '2021-06-01'
  UNION ALL SELECT 'leila@agritech.tn', 'Récolte',                  'Faucheuse rotative',             'Bon état',      '2019-05-14'
  UNION ALL SELECT 'leila@agritech.tn', 'Traitement des cultures',  'Pulvérisateur porté 400 L',      'Neuf',          '2026-01-08'
  UNION ALL SELECT 'leila@agritech.tn', 'Tracteurs',                'Tracteur John Deere 5075E',      'Bon état',      '2021-03-15'
  UNION ALL SELECT 'admin@agritech.tn', 'Outils de travail du sol', 'Herse rotative 3 m',             'Usé',           '2016-10-02'
) AS d
JOIN User u ON u.email = d.email
JOIN CategorieMateriel c ON c.nom_categorie = d.cat;

-- ---------------------------------------------------------------
-- Module Énergie : catégories fixes + sources (partagées si id_user NULL) + opérations
-- ---------------------------------------------------------------
INSERT INTO Categorie_Energie (nom_categorie) VALUES ('Durable'), ('Non durable');

-- id_user reste NULL : sources créées par l'admin = partagées avec tous les agriculteurs
INSERT INTO Energie (id_categorie, nom_energie, type) VALUES
  ((SELECT id_categorie FROM Categorie_Energie WHERE nom_categorie = 'Durable'),     'Solaire',               'Électrique'),
  ((SELECT id_categorie FROM Categorie_Energie WHERE nom_categorie = 'Durable'),     'Éolien',                'Électrique'),
  ((SELECT id_categorie FROM Categorie_Energie WHERE nom_categorie = 'Durable'),     'Biomasse',              'Thermique'),
  ((SELECT id_categorie FROM Categorie_Energie WHERE nom_categorie = 'Durable'),     'Hydraulique',           'Électrique'),
  ((SELECT id_categorie FROM Categorie_Energie WHERE nom_categorie = 'Non durable'), 'Gasoil',                'Carburant'),
  ((SELECT id_categorie FROM Categorie_Energie WHERE nom_categorie = 'Non durable'), 'Essence',               'Carburant'),
  ((SELECT id_categorie FROM Categorie_Energie WHERE nom_categorie = 'Non durable'), 'Gaz butane',            'Thermique'),
  ((SELECT id_categorie FROM Categorie_Energie WHERE nom_categorie = 'Non durable'), 'Électricité du réseau', 'Électrique');

-- Une source privée de Sami (visible par lui seul)
INSERT INTO Energie (id_user, id_categorie, nom_energie, type) VALUES
  ((SELECT id_user FROM User WHERE email = 'sami@agritech.tn'),
   (SELECT id_categorie FROM Categorie_Energie WHERE nom_categorie = 'Durable'), 'Panneaux de la ferme Ben Ali', 'Électrique');

-- Productions / consommations (quantité en kWh > 0, date passée)
INSERT INTO Production_Consommation (id_user, id_energie, type_operation, quantite, date_operation)
SELECT u.id_user, e.id_energie, d.type_operation, d.quantite, d.date_operation
FROM (
  SELECT 'sami@agritech.tn' AS email, 'Panneaux de la ferme Ben Ali' AS energie, 'Production' AS type_operation, 320.50 AS quantite, '2026-10-05' AS date_operation
  UNION ALL SELECT 'sami@agritech.tn',  'Gasoil',                'Consommation', 145.00, '2026-10-12'
  UNION ALL SELECT 'sami@agritech.tn',  'Électricité du réseau', 'Consommation',  88.75, '2026-11-02'
  UNION ALL SELECT 'leila@agritech.tn', 'Solaire',               'Production',   210.00, '2026-10-20'
  UNION ALL SELECT 'leila@agritech.tn', 'Gaz butane',            'Consommation',  35.40, '2026-11-08'
) AS d
JOIN User u ON u.email = d.email
JOIN Energie e ON e.nom_energie = d.energie;

-- ---------------------------------------------------------------
-- Module Plantes : plantes des agriculteurs + leurs traitements
-- Types : legume, fruit, cereale, aromatique, autre — statuts : planifie, effectue, annule (PlanteController)
-- Les dates sont relatives à aujourd'hui, pour que les règles (pas de planifié dans le passé, 7 jours entre
-- deux traitements, alerte « 30 jours sans traitement ») restent vraies quel que soit le jour d'import.
-- ---------------------------------------------------------------
INSERT INTO Plante (id_user, nom, description, type)
SELECT u.id_user, d.nom, d.description, d.type
FROM (
  SELECT 'sami@agritech.tn' AS email, 'Tomates cerises' AS nom, 'Serre n°2, variété précoce' AS description, 'legume' AS type
  UNION ALL SELECT 'sami@agritech.tn',  'Oliviers',  'Parcelle nord, 40 arbres',   'fruit'
  UNION ALL SELECT 'sami@agritech.tn',  'Blé dur',   'Parcelle est, semé en novembre', 'cereale'
  UNION ALL SELECT 'leila@agritech.tn', 'Menthe',    'Culture en pots',            'aromatique'
  UNION ALL SELECT 'leila@agritech.tn', 'Fraises',   'Tunnel plastique',           'fruit'
) AS d
JOIN User u ON u.email = d.email;

INSERT INTO Traitement (id_plante, description, date_traitement, statut)
SELECT p.id_plante, d.description, d.date_traitement, d.statut
FROM (
  SELECT 'sami@agritech.tn' AS email, 'Tomates cerises' AS plante, 'Traitement préventif contre le mildiou' AS description, CURDATE() - INTERVAL 12 DAY AS date_traitement, 'effectue' AS statut
  UNION ALL SELECT 'sami@agritech.tn',  'Tomates cerises', 'Pulvérisation de bouillie bordelaise',        CURDATE() + INTERVAL 5 DAY,   'planifie'
  UNION ALL SELECT 'sami@agritech.tn',  'Oliviers',        'Traitement contre la mouche de l''olive',     CURDATE() - INTERVAL 45 DAY,  'effectue'
  UNION ALL SELECT 'sami@agritech.tn',  'Oliviers',        'Traitement annulé à cause de la pluie',       CURDATE() - INTERVAL 20 DAY,  'annule'
  UNION ALL SELECT 'leila@agritech.tn', 'Menthe',          'Traitement au savon noir contre les pucerons', CURDATE() - INTERVAL 3 DAY,   'effectue'
  UNION ALL SELECT 'leila@agritech.tn', 'Fraises',         'Traitement biologique contre l''oïdium',      CURDATE() + INTERVAL 10 DAY,  'planifie'
) AS d
JOIN User u ON u.email = d.email
JOIN Plante p ON p.id_user = u.id_user AND p.nom = d.plante;
