-- AgriTech : base de données complète (tables + comptes et données de test). Diagramme : docs/diagram.md
--
-- C'est le SEUL fichier à importer : phpMyAdmin > Importer > schema.sql
--   ou, depuis le dossier du projet : C:\xampp\mysql\bin\mysql -u root -e "source schema.sql"
--
-- ATTENTION : l'import efface toutes les données de la base « agritech », puis recrée tout.
-- Pour garder ses données : importer seulement les fichiers migration_*.sql manquants (ordre dans README.md).
-- Toutes les migrations sont déjà dans ce fichier.
--
-- Comptes de test (mots de passe hachés avec password_hash, jamais en clair dans la base) :
--   Admin        admin@agritech.tn   / Admin1234
--   Agriculteur  sami@agritech.tn    / Farmer1234
--   Agriculteur  leila@agritech.tn   / Farmer1234
--   Agriculteur  karim@agritech.tn   / Farmer1234   (compte INACTIF : connexion refusée)
--   Agriculteur  nadia@agritech.tn   / Farmer1234   (compte ARCHIVÉ : connexion refusée, filtre « Archivé » de la liste des utilisateurs)
--
-- Tous les modules ont des données : utilisateurs, matériel, énergie, plantes, drones, forum (à la fin de ce fichier).

SET NAMES utf8mb4; -- accents corrects même depuis la ligne de commande Windows

CREATE DATABASE IF NOT EXISTS agritech
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE agritech;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS Limite_Energie, MouvementSolde, RechargeStripe, Traitement, Plante, Commentaire, Publication,
  Production_Consommation, Energie, Categorie_Energie,
  NotificationMateriel, CommandeMateriel, Materiel, CategorieMateriel, MissionDrone, Drone, DemandeFermeture, User;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------
-- Users
-- ---------------------------------------------------------------
CREATE TABLE User (
  id_user  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nom      VARCHAR(100) NOT NULL,
  prenom   VARCHAR(100) NOT NULL,
  email    VARCHAR(190) NOT NULL,
  password VARCHAR(255) NOT NULL COMMENT 'password_hash() output, never plain text',
  role     ENUM('admin','agriculteur') NOT NULL DEFAULT 'agriculteur',
  statut   ENUM('actif','inactif') NOT NULL DEFAULT 'actif' COMMENT 'inactif = cannot log in',
  photo    VARCHAR(255) NULL COMMENT 'profile picture file name (Views/uploads/avatars/), NULL = none',
  face_descriptor TEXT NULL COMMENT 'Face ID: JSON array of 128 numbers computed in the browser (no image stored), NULL = not enrolled',
  archive  TINYINT(1)   NOT NULL DEFAULT 0 COMMENT '1 = archived by the admin: hidden from the users list, always inactif',
  solde    DECIMAL(12,2) NOT NULL DEFAULT 0 COMMENT 'balance in points (1 point = 1 TND), always the sum of MouvementSolde',
  PRIMARY KEY (id_user),
  UNIQUE KEY uq_user_email (email)
) ENGINE=InnoDB;

-- Account closing requests (a user explains why; the admin sees it as a notification)
CREATE TABLE DemandeFermeture (
  id_demande   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_user      INT UNSIGNED NOT NULL,
  description  TEXT         NOT NULL,
  date_demande DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  statut       ENUM('en_attente','traitee') NOT NULL DEFAULT 'en_attente',
  PRIMARY KEY (id_demande),
  KEY idx_demande_user (id_user),
  CONSTRAINT fk_demande_user FOREIGN KEY (id_user) REFERENCES User (id_user) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Drones module
-- ---------------------------------------------------------------
CREATE TABLE Drone (
  id_drone  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nom_drone VARCHAR(100) NOT NULL,
  modele    VARCHAR(100) NOT NULL,
  etat      VARCHAR(50)  NOT NULL,
  types_mission  VARCHAR(100) NOT NULL DEFAULT 'Surveillance,Cartographie,Pulvérisation',
  surface_max_ha DECIMAL(7,2) NOT NULL DEFAULT 100,
  seuil_revision INT UNSIGNED NOT NULL DEFAULT 5 COMMENT 'missions terminées avant révision',
  vols_revision  INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'missions terminées à la dernière révision',
  date_revision  DATE         NULL,
  type_usage     VARCHAR(30)  NOT NULL DEFAULT 'Surveillance',
  description    TEXT         NULL,
  photo          VARCHAR(100) NULL,
  PRIMARY KEY (id_drone)
) ENGINE=InnoDB;

CREATE TABLE MissionDrone (
  id_mission   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_user      INT UNSIGNED NOT NULL,
  id_drone     INT UNSIGNED NOT NULL,
  date_mission DATE         NOT NULL,
  zone         VARCHAR(150) NOT NULL,
  statut       VARCHAR(50)  NOT NULL,
  type_mission  VARCHAR(30)  NOT NULL DEFAULT 'Surveillance',
  polygone      TEXT         NULL COMMENT 'JSON [[lat,lng],...]',
  surface_ha    DECIMAL(8,2) NULL,
  duree_min     INT UNSIGNED NULL,
  latitude      DECIMAL(9,6) NULL,
  longitude     DECIMAL(9,6) NULL,
  meteo_avis    VARCHAR(30)  NULL,
  meteo_resume  VARCHAR(255) NULL,
  code_qr       CHAR(16)     NULL,
  id_plante     INT UNSIGNED NULL COMMENT 'FK ajoutée après la table Plante',
  id_traitement INT UNSIGNED NULL,
  PRIMARY KEY (id_mission),
  KEY idx_mission_user (id_user),
  KEY idx_mission_drone (id_drone),
  CONSTRAINT fk_mission_user  FOREIGN KEY (id_user)  REFERENCES User (id_user)   ON DELETE CASCADE  ON UPDATE CASCADE,
  CONSTRAINT fk_mission_drone FOREIGN KEY (id_drone) REFERENCES Drone (id_drone) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Materiels module
-- ---------------------------------------------------------------
CREATE TABLE CategorieMateriel (
  id_categorie  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nom_categorie VARCHAR(100) NOT NULL,
  description   VARCHAR(255) NULL COMMENT 'optional short description',
  PRIMARY KEY (id_categorie),
  UNIQUE KEY uq_catmat_nom (nom_categorie)
) ENGINE=InnoDB;

CREATE TABLE Materiel (
  id_materiel      INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_user          INT UNSIGNED NOT NULL,
  id_categorie     INT UNSIGNED NOT NULL,
  nom              VARCHAR(150) NOT NULL,
  etat             VARCHAR(50)  NOT NULL COMMENT 'Neuf | Bon état | Usé | En panne | En réparation (checked in PHP + JS)',
  date_acquisition DATE         NOT NULL COMMENT 'purchase date, not in the future (checked in PHP + JS)',
  prix             DECIMAL(10,2) NOT NULL COMMENT 'shop: unit price in TND, > 0',
  quantite         INT UNSIGNED  NOT NULL DEFAULT 1 COMMENT 'shop: stock, lowered by each purchase / reservation',
  mode_offre       ENUM('vente','reservation','vente_reservation') NOT NULL DEFAULT 'vente' COMMENT 'shop: what buyers can do',
  seuil_alerte     INT UNSIGNED  NOT NULL DEFAULT 2 COMMENT 'shop: owner notified when stock <= this value',
  code_qr          CHAR(16) CHARACTER SET ascii COLLATE ascii_bin NULL COMMENT 'random secret code of the QR code, created on first use',
  archive          TINYINT(1)   NOT NULL DEFAULT 0 COMMENT '1 = archived: hidden from the shop, contracts still valid',
  PRIMARY KEY (id_materiel),
  UNIQUE KEY uq_materiel_code_qr (code_qr),
  KEY idx_materiel_user (id_user),
  KEY idx_materiel_cat (id_categorie),
  CONSTRAINT fk_materiel_user FOREIGN KEY (id_user)      REFERENCES User (id_user)                 ON DELETE CASCADE  ON UPDATE CASCADE,
  CONSTRAINT fk_materiel_cat  FOREIGN KEY (id_categorie) REFERENCES CategorieMateriel (id_categorie) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- Shop: purchases and reservations of a material by another farmer
CREATE TABLE CommandeMateriel (
  id_commande      INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_materiel      INT UNSIGNED NOT NULL,
  id_user          INT UNSIGNED NOT NULL COMMENT 'buyer',
  type_commande    ENUM('achat','reservation') NOT NULL,
  quantite         INT UNSIGNED NOT NULL,
  prix_unitaire    DECIMAL(10,2) NOT NULL COMMENT 'price copied at order time',
  date_commande    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  date_reservation DATE         NULL COMMENT 'reservation only: date the material is booked for',
  statut           ENUM('confirmee','en_cours','annulee','refusee','terminee') NOT NULL COMMENT 'achat = confirmee; reservation = en_cours (waiting for the seller) -> confirmee (accepted) -> terminee (returned), or refusee / annulee',
  paiement         ENUM('non_paye','bloque','paye','rembourse') NOT NULL DEFAULT 'non_paye' COMMENT 'points of the buyer: bloque = held, paye = given to the seller, rembourse = given back; non_paye = order older than the balance',
  commission       DECIMAL(10,2) NOT NULL DEFAULT 0 COMMENT 'points kept by AgriTech when the seller is paid',
  code_qr          CHAR(16) CHARACTER SET ascii COLLATE ascii_bin NULL COMMENT 'random secret code of the contract QR code, created on first use',
  PRIMARY KEY (id_commande),
  UNIQUE KEY uq_commande_code_qr (code_qr),
  KEY idx_commande_materiel (id_materiel),
  KEY idx_commande_user (id_user),
  CONSTRAINT fk_commande_materiel FOREIGN KEY (id_materiel) REFERENCES Materiel (id_materiel) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_commande_user     FOREIGN KEY (id_user)     REFERENCES User (id_user)         ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- Shop: notifications for the owner of a material (new order, low stock, out of stock, cancellation)
CREATE TABLE NotificationMateriel (
  id_notification INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_user         INT UNSIGNED NOT NULL COMMENT 'recipient',
  id_materiel     INT UNSIGNED NULL,
  type            ENUM('commande','stock_bas','rupture','annulation','confirmation','refus','retour','energie') NOT NULL,
  message         VARCHAR(255) NOT NULL,
  lu              TINYINT(1)   NOT NULL DEFAULT 0,
  date_notif      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_notification),
  KEY idx_notif_user (id_user, lu),
  CONSTRAINT fk_notif_user     FOREIGN KEY (id_user)     REFERENCES User (id_user)         ON DELETE CASCADE  ON UPDATE CASCADE,
  CONSTRAINT fk_notif_materiel FOREIGN KEY (id_materiel) REFERENCES Materiel (id_materiel) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- Shop: top-ups paid on Stripe, and history of every balance
CREATE TABLE RechargeStripe (
  id_recharge    INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  id_user        INT UNSIGNED  NOT NULL,
  session_stripe VARCHAR(255) CHARACTER SET ascii COLLATE ascii_bin NULL COMMENT 'Stripe Checkout Session id (cs_...)',
  montant_eur    DECIMAL(8,2)  NOT NULL COMMENT 'amount paid on Stripe, in euros',
  points         DECIMAL(12,2) NOT NULL COMMENT 'points credited once the payment is confirmed',
  statut         ENUM('en_attente','payee','abandonnee') NOT NULL DEFAULT 'en_attente',
  date_creation  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  date_paiement  DATETIME      NULL,
  PRIMARY KEY (id_recharge),
  UNIQUE KEY uq_recharge_session (session_stripe),
  KEY idx_recharge_user (id_user, statut),
  CONSTRAINT fk_recharge_user FOREIGN KEY (id_user) REFERENCES User (id_user) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE MouvementSolde (
  id_mouvement   INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  id_user        INT UNSIGNED  NOT NULL,
  id_commande    INT UNSIGNED  NULL,
  id_recharge    INT UNSIGNED  NULL,
  type           ENUM('recharge','achat','reservation','remboursement','vente') NOT NULL,
  montant        DECIMAL(12,2) NOT NULL COMMENT 'points: > 0 credit, < 0 debit',
  solde_apres    DECIMAL(12,2) NOT NULL,
  libelle        VARCHAR(255)  NOT NULL,
  date_mouvement DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_mouvement),
  UNIQUE KEY uq_mouvement_recharge (id_recharge),
  KEY idx_mouvement_user (id_user, date_mouvement),
  CONSTRAINT fk_mouvement_user     FOREIGN KEY (id_user)     REFERENCES User (id_user)                 ON DELETE CASCADE  ON UPDATE CASCADE,
  CONSTRAINT fk_mouvement_commande FOREIGN KEY (id_commande) REFERENCES CommandeMateriel (id_commande) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT fk_mouvement_recharge FOREIGN KEY (id_recharge) REFERENCES RechargeStripe (id_recharge)   ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Energie module
-- ---------------------------------------------------------------
CREATE TABLE Categorie_Energie (
  id_categorie  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nom_categorie VARCHAR(100) NOT NULL,
  PRIMARY KEY (id_categorie),
  UNIQUE KEY uq_catener_nom (nom_categorie)
) ENGINE=InnoDB;

CREATE TABLE Energie (
  id_energie   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_user      INT UNSIGNED NULL COMMENT 'NULL = source created by an admin (shared); otherwise private to this farmer',
  id_categorie INT UNSIGNED NOT NULL,
  nom_energie  VARCHAR(100) NOT NULL,
  type         VARCHAR(50)  NOT NULL,
  PRIMARY KEY (id_energie),
  KEY idx_energie_user (id_user),
  KEY idx_energie_cat (id_categorie),
  CONSTRAINT fk_energie_user FOREIGN KEY (id_user)      REFERENCES User (id_user)                  ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT fk_energie_cat  FOREIGN KEY (id_categorie) REFERENCES Categorie_Energie (id_categorie) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE Production_Consommation (
  id_pc          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_user        INT UNSIGNED NOT NULL,
  id_energie     INT UNSIGNED NOT NULL,
  type_operation ENUM('Production','Consommation') NOT NULL,
  quantite       DECIMAL(10,2) NOT NULL COMMENT 'kWh, must be > 0 (checked in PHP + JS)',
  date_operation DATE NOT NULL,
  PRIMARY KEY (id_pc),
  KEY idx_pc_user (id_user),
  KEY idx_pc_energie (id_energie),
  CONSTRAINT fk_pc_user    FOREIGN KEY (id_user)    REFERENCES User (id_user)       ON DELETE CASCADE  ON UPDATE CASCADE,
  CONSTRAINT fk_pc_energie FOREIGN KEY (id_energie) REFERENCES Energie (id_energie) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Forum module
-- ---------------------------------------------------------------
CREATE TABLE Publication (
  id_publication INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_user        INT UNSIGNED NOT NULL,
  contenu        TEXT         NOT NULL,
  date_pub       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  image          VARCHAR(255) NULL,
  PRIMARY KEY (id_publication),
  KEY idx_pub_user (id_user),
  CONSTRAINT fk_pub_user FOREIGN KEY (id_user) REFERENCES User (id_user) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE Commentaire (
  id_commentaire INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_user        INT UNSIGNED NOT NULL,
  id_publication INT UNSIGNED NOT NULL,
  contenu        TEXT         NOT NULL,
  date_com       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_commentaire),
  KEY idx_com_user (id_user),
  KEY idx_com_pub (id_publication),
  CONSTRAINT fk_com_user FOREIGN KEY (id_user)        REFERENCES User (id_user)               ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_com_pub  FOREIGN KEY (id_publication) REFERENCES Publication (id_publication) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Plantes module
-- ---------------------------------------------------------------
CREATE TABLE Plante (
  id_plante   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_user     INT UNSIGNED NOT NULL,
  nom         VARCHAR(150) NOT NULL,
  description TEXT         NULL,
  type        VARCHAR(50)  NOT NULL,
  PRIMARY KEY (id_plante),
  KEY idx_plante_user (id_user),
  CONSTRAINT fk_plante_user FOREIGN KEY (id_user) REFERENCES User (id_user) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE Traitement (
  id_traitement   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_plante       INT UNSIGNED NOT NULL,
  description     TEXT         NOT NULL,
  date_traitement DATE         NOT NULL,
  statut          VARCHAR(50)  NOT NULL,
  PRIMARY KEY (id_traitement),
  KEY idx_trait_plante (id_plante),
  CONSTRAINT fk_trait_plante FOREIGN KEY (id_plante) REFERENCES Plante (id_plante) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- Limite mensuelle de consommation d'energie
CREATE TABLE IF NOT EXISTS Limite_Energie (
  id_user INT UNSIGNED NOT NULL,
  limite  DECIMAL(10,2) NOT NULL COMMENT 'kWh de consommation par mois',
  PRIMARY KEY (id_user),
  CONSTRAINT fk_limite_user FOREIGN KEY (id_user) REFERENCES User (id_user) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ===============================================================
-- Données de test
-- ===============================================================

-- ---------------------------------------------------------------
-- Utilisateurs
-- ---------------------------------------------------------------
INSERT INTO User (nom, prenom, email, password, role, statut) VALUES
  ('Admin',    'Test',  'admin@agritech.tn', '$2y$10$3n4FkoH3NuCmod3MrHC1WO2HTD4AnnnGfjKjxWiUGTtAD5uWukU1q', 'admin',       'actif'),
  ('Ben Ali',  'Sami',  'sami@agritech.tn',  '$2y$10$esi37NA.ka5CsQYQ.JvLB.Whts3KiYbSN79Q6xTohwNT9byb4FPl6', 'agriculteur', 'actif'),
  ('Trabelsi', 'Leila', 'leila@agritech.tn', '$2y$10$esi37NA.ka5CsQYQ.JvLB.Whts3KiYbSN79Q6xTohwNT9byb4FPl6', 'agriculteur', 'actif'),
  ('Jlassi',   'Karim', 'karim@agritech.tn', '$2y$10$esi37NA.ka5CsQYQ.JvLB.Whts3KiYbSN79Q6xTohwNT9byb4FPl6', 'agriculteur', 'inactif');

-- Compte archivé : il a un contrat (voir plus bas), donc l'admin peut l'archiver mais pas le supprimer
INSERT INTO User (nom, prenom, email, password, role, statut, archive) VALUES
  ('Gharbi',   'Nadia', 'nadia@agritech.tn', '$2y$10$esi37NA.ka5CsQYQ.JvLB.Whts3KiYbSN79Q6xTohwNT9byb4FPl6', 'agriculteur', 'inactif', 1);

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

-- Boutique : prix (TND), stock, mode (vente | reservation | vente_reservation), seuil d'alerte du stock.
-- L'admin utilise aussi la boutique comme un agriculteur (une annonce) ; il modère depuis l'espace administrateur.
INSERT INTO Materiel (id_user, id_categorie, nom, etat, date_acquisition, prix, quantite, mode_offre, seuil_alerte)
SELECT u.id_user, c.id_categorie, d.nom, d.etat, d.date_acquisition, d.prix, d.quantite, d.mode_offre, d.seuil_alerte
FROM (
  SELECT 'sami@agritech.tn'  AS email, 'Tracteurs'                AS cat, 'Tracteur Massey Ferguson 290'  AS nom, 'En panne'      AS etat, '2015-04-20' AS date_acquisition, 45000.00 AS prix, 1 AS quantite, 'vente' AS mode_offre, 0 AS seuil_alerte
  UNION ALL SELECT 'sami@agritech.tn',  'Outils de travail du sol', 'Charrue réversible 3 socs',  'Bon état',      '2022-09-12',  3200.00,  2, 'vente_reservation', 1
  UNION ALL SELECT 'sami@agritech.tn',  'Irrigation',               'Goutte-à-goutte 1 ha',       'Neuf',          '2025-03-10',   850.00, 10, 'vente',             3
  UNION ALL SELECT 'sami@agritech.tn',  'Semis et plantation',      'Semoir pneumatique 4 rangs', 'Usé',           '2018-02-05',  1200.00,  0, 'reservation',       0
  UNION ALL SELECT 'sami@agritech.tn',  'Transport',                'Remorque agricole 6 t',      'Bon état',      '2020-07-18',  5400.00,  3, 'vente_reservation', 2
  UNION ALL SELECT 'leila@agritech.tn', 'Irrigation',               'Pompe solaire 2 kW',         'En réparation', '2021-06-01',  2600.00,  2, 'vente',             1
  UNION ALL SELECT 'leila@agritech.tn', 'Récolte',                  'Faucheuse rotative',         'Bon état',      '2019-05-14',  4100.00,  1, 'reservation',       0
  UNION ALL SELECT 'leila@agritech.tn', 'Traitement des cultures',  'Pulvérisateur porté 400 L',  'Neuf',          '2026-01-08',  1900.00,  4, 'vente',             4
  UNION ALL SELECT 'leila@agritech.tn', 'Tracteurs',                'Tracteur John Deere 5075E',  'Bon état',      '2021-03-15', 98000.00,  0, 'vente_reservation', 0
  UNION ALL SELECT 'leila@agritech.tn', 'Outils de travail du sol', 'Herse rotative 3 m',         'Usé',           '2016-10-02',  2300.00,  2, 'vente',             1
  UNION ALL SELECT 'admin@agritech.tn', 'Transport',                'Chariot de récolte',         'Bon état',      '2022-04-10',   650.00,  5, 'vente_reservation', 2
  UNION ALL SELECT 'leila@agritech.tn', 'Outils de travail du sol', 'Motoculteur 7 CV',           'Usé',           '2017-03-22',  1450.00,  1, 'vente',             0
  UNION ALL SELECT 'nadia@agritech.tn', 'Traitement des cultures',  'Épandeur d''engrais 500 L',   'Bon état',      '2020-11-03',  2750.00,  1, 'vente',             0
) AS d
JOIN User u ON u.email = d.email
JOIN CategorieMateriel c ON c.nom_categorie = d.cat;

-- Commandes déjà passées (le stock ci-dessus en tient déjà compte) :
--   Leila a réservé le seul semoir de Sami (stock 1 -> 0 : rupture),
--   Sami a acheté 2 pulvérisateurs à Leila (6 -> 4 : stock bas, seuil 4),
--   Sami avait réservé la faucheuse de Leila puis a annulé (stock rendu),
--   Sami a réservé le tracteur de Leila pour hier, Leila a accepté (stock 1 -> 0) : il reste à le marquer « rendu ».
--   Leila a réservé une remorque de Sami le mois dernier et l'a rendue (stock rendu),
--   Sami a acheté un motoculteur à Leila, qui a ensuite archivé l'annonce,
--   Sami a acheté un épandeur à Nadia, dont le compte a ensuite été archivé.
-- Contrats PDF : achats et réservations confirmées ou terminées (5 contrats ici). Les codes secrets des QR codes
-- (code_qr) restent NULL : l'application en crée un, aléatoire, à la première utilisation (rien à écrire ici).
-- Cycle d'une réservation : en_cours (en attente du vendeur) -> confirmee (acceptée) -> terminee (rendue),
-- ou refusee (par le vendeur) / annulee (par l'acheteur ou l'admin) ; refus, annulation et retour rendent le stock.
INSERT INTO CommandeMateriel (id_materiel, id_user, type_commande, quantite, prix_unitaire, date_commande, date_reservation, statut)
SELECT m.id_materiel, u.id_user, d.type_commande, d.quantite, m.prix, d.date_commande, d.date_reservation, d.statut
FROM (
  SELECT 'Semoir pneumatique 4 rangs' AS materiel, 'leila@agritech.tn' AS acheteur, 'reservation' AS type_commande, 1 AS quantite, NOW() - INTERVAL 2 DAY AS date_commande, CURDATE() + INTERVAL 7 DAY AS date_reservation, 'en_cours' AS statut
  UNION ALL SELECT 'Pulvérisateur porté 400 L', 'sami@agritech.tn', 'achat',       2, NOW() - INTERVAL 1 DAY,  NULL,                       'confirmee'
  UNION ALL SELECT 'Faucheuse rotative',        'sami@agritech.tn', 'reservation', 1, NOW() - INTERVAL 5 DAY,  CURDATE() + INTERVAL 3 DAY, 'annulee'
  UNION ALL SELECT 'Tracteur John Deere 5075E', 'sami@agritech.tn', 'reservation', 1, NOW() - INTERVAL 6 DAY,  CURDATE() - INTERVAL 1 DAY, 'confirmee'
  UNION ALL SELECT 'Remorque agricole 6 t',     'leila@agritech.tn', 'reservation', 1, NOW() - INTERVAL 30 DAY, CURDATE() - INTERVAL 25 DAY, 'terminee'
  UNION ALL SELECT 'Motoculteur 7 CV',          'sami@agritech.tn', 'achat',       1, NOW() - INTERVAL 40 DAY, NULL,                       'confirmee'
  UNION ALL SELECT 'Épandeur d''engrais 500 L',  'sami@agritech.tn', 'achat',       1, NOW() - INTERVAL 60 DAY, NULL,                       'confirmee'
) AS d
JOIN Materiel m ON m.nom = d.materiel
JOIN User u ON u.email = d.acheteur;

-- ---------------------------------------------------------------
-- Points (1 point = 1 TND) : recharges de démonstration (sans vrai paiement Stripe) et paiement des commandes ci-dessus
-- ---------------------------------------------------------------
-- 5 % de commission (SoldeController::COMMISSION_POURCENT) sur les achats et les réservations terminées
UPDATE CommandeMateriel SET
  paiement = CASE statut WHEN 'terminee' THEN 'paye' WHEN 'annulee' THEN 'rembourse' WHEN 'refusee' THEN 'rembourse'
             ELSE IF(type_commande = 'achat', 'paye', 'bloque') END;
UPDATE CommandeMateriel SET commission = ROUND(quantite * prix_unitaire * 0.05, 2) WHERE paiement = 'paye';

-- 1 euro = 3 points. Sami recharge beaucoup : il a réservé un tracteur à 98 000 points.
INSERT INTO RechargeStripe (id_user, montant_eur, points, statut, date_creation, date_paiement)
SELECT u.id_user, d.eur, d.eur * 3, 'payee', NOW() - INTERVAL d.jours DAY, NOW() - INTERVAL d.jours DAY
FROM (
  SELECT 'sami@agritech.tn' AS email, 10000 AS eur, 70 AS jours
  UNION ALL SELECT 'sami@agritech.tn', 10000, 45
  UNION ALL SELECT 'sami@agritech.tn', 10000, 20
  UNION ALL SELECT 'sami@agritech.tn', 10000, 10
  UNION ALL SELECT 'leila@agritech.tn', 3000, 35
) AS d
JOIN User u ON u.email = d.email;

-- Historique : recharges, paiements des acheteurs, remboursement, ventes. solde_apres est calculé juste après.
INSERT INTO MouvementSolde (id_user, id_commande, id_recharge, type, montant, solde_apres, libelle, date_mouvement)
SELECT x.id_user, x.id_commande, x.id_recharge, x.type, x.montant,
       SUM(x.montant) OVER (PARTITION BY x.id_user ORDER BY x.date_mouvement, x.rang, x.id_ligne), x.libelle, x.date_mouvement
FROM (
  SELECT id_user, NULL AS id_commande, id_recharge, 'recharge' AS type, points AS montant,
         CONCAT('Recharge par carte (', REPLACE(FORMAT(montant_eur, 2, 'de_DE'), '.', ' '), ' €)') AS libelle, date_paiement AS date_mouvement, 1 AS rang, id_recharge AS id_ligne
  FROM RechargeStripe
  UNION ALL
  SELECT c.id_user, c.id_commande, NULL, c.type_commande, -c.quantite * c.prix_unitaire,
         CONCAT(IF(c.type_commande = 'achat', 'Achat de ', 'Réservation de '), c.quantite, ' × « ', m.nom, ' »'), c.date_commande, 2, c.id_commande
  FROM CommandeMateriel c JOIN Materiel m ON m.id_materiel = c.id_materiel
  UNION ALL
  SELECT c.id_user, c.id_commande, NULL, 'remboursement', c.quantite * c.prix_unitaire,
         CONCAT('Remboursement : ', c.quantite, ' × « ', m.nom, ' »'), c.date_commande + INTERVAL 1 DAY, 3, c.id_commande
  FROM CommandeMateriel c JOIN Materiel m ON m.id_materiel = c.id_materiel WHERE c.paiement = 'rembourse'
  UNION ALL
  SELECT m.id_user, c.id_commande, NULL, 'vente', c.quantite * c.prix_unitaire - c.commission,
         CONCAT(IF(c.type_commande = 'achat', 'Vente de ', 'Réservation terminée : '), c.quantite, ' × « ', m.nom, ' » (commission 5 % : ', REPLACE(FORMAT(c.commission, 2, 'de_DE'), '.', ' '), ')'),
         IF(c.type_commande = 'achat', c.date_commande, TIMESTAMP(c.date_reservation, '10:00:00')), 4, c.id_commande
  FROM CommandeMateriel c JOIN Materiel m ON m.id_materiel = c.id_materiel WHERE c.paiement = 'paye'
) AS x
ORDER BY x.date_mouvement, x.rang, x.id_ligne;

UPDATE User SET solde = (SELECT COALESCE(SUM(s.montant), 0) FROM MouvementSolde s WHERE s.id_user = User.id_user);

-- Annonce archivée : absente de la boutique, visible avec « Afficher : Archivées », contrat toujours valide
UPDATE Materiel SET archive = 1 WHERE nom = 'Motoculteur 7 CV';

-- Notifications des propriétaires (les mêmes que l'application aurait créées)
INSERT INTO NotificationMateriel (id_user, id_materiel, type, message, lu, date_notif)
SELECT m.id_user, m.id_materiel, d.type, d.message, d.lu, d.date_notif
FROM (
  SELECT 'Semoir pneumatique 4 rangs' AS materiel, 'commande' AS type, 'Leila Trabelsi a réservé 1 × « Semoir pneumatique 4 rangs ».' AS message, 0 AS lu, NOW() - INTERVAL 2 DAY AS date_notif
  UNION ALL SELECT 'Semoir pneumatique 4 rangs', 'rupture',    'Rupture de stock : « Semoir pneumatique 4 rangs » n''est plus disponible (0 en stock).', 0, NOW() - INTERVAL 2 DAY
  UNION ALL SELECT 'Pulvérisateur porté 400 L',  'commande',   'Sami Ben Ali a acheté 2 × « Pulvérisateur porté 400 L ».', 0, NOW() - INTERVAL 1 DAY
  UNION ALL SELECT 'Pulvérisateur porté 400 L',  'stock_bas',  'Stock bas : il reste 4 « Pulvérisateur porté 400 L » (seuil d''alerte : 4).', 0, NOW() - INTERVAL 1 DAY
  UNION ALL SELECT 'Faucheuse rotative',         'annulation', 'Sami Ben Ali a annulé sa réservation de 1 × « Faucheuse rotative ». Le stock a été rendu.', 1, NOW() - INTERVAL 4 DAY
  UNION ALL SELECT 'Tracteur John Deere 5075E',  'commande',   'Sami Ben Ali demande à réserver 1 × « Tracteur John Deere 5075E ».', 1, NOW() - INTERVAL 6 DAY
) AS d
JOIN Materiel m ON m.nom = d.materiel;

-- Notification de l'acheteur : Leila a accepté la réservation du tracteur
INSERT INTO NotificationMateriel (id_user, id_materiel, type, message, lu, date_notif)
SELECT u.id_user, m.id_materiel, 'confirmation', 'Leila Trabelsi a accepté votre réservation de 1 × « Tracteur John Deere 5075E ».', 1, NOW() - INTERVAL 5 DAY
FROM User u JOIN Materiel m ON m.nom = 'Tracteur John Deere 5075E'
WHERE u.email = 'sami@agritech.tn';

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

-- ---------------------------------------------------------------
-- Module Énergie : mois en cours + limites mensuelles
-- (Sami approche de sa limite, Leila l'a dépassée). LEAST(...) : la date reste dans le mois en cours.
-- ---------------------------------------------------------------
INSERT INTO Production_Consommation (id_user, id_energie, type_operation, quantite, date_operation)
SELECT u.id_user, e.id_energie, d.type_operation, d.quantite, CURDATE() - INTERVAL LEAST(d.jours, DAY(CURDATE()) - 1) DAY
FROM (
  SELECT 'sami@agritech.tn' AS email, 'Panneaux de la ferme Ben Ali' AS energie, 'Production' AS type_operation, 280.00 AS quantite, 2 AS jours
  UNION ALL SELECT 'sami@agritech.tn',  'Gasoil',                'Consommation', 160.00, 4
  UNION ALL SELECT 'sami@agritech.tn',  'Électricité du réseau', 'Consommation',  95.50, 1
  UNION ALL SELECT 'leila@agritech.tn', 'Éolien',                'Production',   140.00, 3
  UNION ALL SELECT 'leila@agritech.tn', 'Électricité du réseau', 'Consommation', 125.00, 2
) AS d
JOIN User u ON u.email = d.email
JOIN Energie e ON e.nom_energie = d.energie;

INSERT INTO Limite_Energie (id_user, limite)
SELECT id_user, IF(email = 'sami@agritech.tn', 300, 100) FROM User WHERE email IN ('sami@agritech.tn', 'leila@agritech.tn');

-- ---------------------------------------------------------------
-- Module Drones : drones + missions
-- États : Disponible, En mission, En maintenance, Hors service (DroneController)
-- Statuts : Planifiée, En cours, Terminée, Annulée (MissionDroneController)
-- Un drone est « En mission » seulement s'il a une mission « En cours ».
-- « AgriScan 5 » n'a aucune mission : c'est le seul que l'admin peut supprimer.
-- ---------------------------------------------------------------
INSERT INTO Drone (nom_drone, modele, etat) VALUES
  ('AgriScan 1', 'DJI Mavic 3 Multispectral', 'En mission'),
  ('AgriScan 2', 'DJI Agras T30',             'Disponible'),
  ('AgriScan 3', 'Parrot Anafi USA',          'En maintenance'),
  ('AgriScan 4', 'senseFly eBee X',           'Hors service'),
  ('AgriScan 5', 'DJI Agras T10',             'Disponible');

INSERT INTO MissionDrone (id_user, id_drone, date_mission, zone, statut)
SELECT u.id_user, dr.id_drone, d.date_mission, d.zone, d.statut
FROM (
  SELECT 'sami@agritech.tn' AS email, 'AgriScan 1' AS drone, CURDATE() AS date_mission, 'Parcelle nord : oliviers' AS zone, 'En cours' AS statut
  UNION ALL SELECT 'sami@agritech.tn',  'AgriScan 2', CURDATE() + INTERVAL 6 DAY,  'Parcelle est : blé dur',         'Planifiée'
  UNION ALL SELECT 'sami@agritech.tn',  'AgriScan 1', CURDATE() - INTERVAL 15 DAY, 'Serre n°2 : tomates cerises',    'Terminée'
  UNION ALL SELECT 'sami@agritech.tn',  'AgriScan 3', CURDATE() - INTERVAL 30 DAY, 'Parcelle nord : oliviers',       'Terminée'
  UNION ALL SELECT 'leila@agritech.tn', 'AgriScan 2', CURDATE() + INTERVAL 9 DAY,  'Tunnel plastique : fraises',     'Planifiée'
  UNION ALL SELECT 'leila@agritech.tn', 'AgriScan 2', CURDATE() - INTERVAL 8 DAY,  'Tunnel plastique : fraises',     'Terminée'
  UNION ALL SELECT 'leila@agritech.tn', 'AgriScan 4', CURDATE() - INTERVAL 21 DAY, 'Culture de menthe',              'Annulée'
) AS d
JOIN User u ON u.email = d.email
JOIN Drone dr ON dr.nom_drone = d.drone;

-- ---------------------------------------------------------------
-- Module Forum : publications + commentaires (sans image : à envoyer depuis le formulaire)
-- Deux publications sans réponse, pour tester le filtre « sans réponse ».
-- ---------------------------------------------------------------
INSERT INTO Publication (id_user, contenu, date_pub)
SELECT u.id_user, d.contenu, NOW() - INTERVAL d.jours DAY
FROM (
  SELECT 'sami@agritech.tn' AS email, 'Mes tomates cerises ont des taches brunes sur les feuilles du bas. Est-ce le mildiou ? Que me conseillez-vous ?' AS contenu, 9 AS jours
  UNION ALL SELECT 'leila@agritech.tn', 'Quel est le meilleur moment pour récolter les olives dans le nord : début ou fin novembre ?', 7
  UNION ALL SELECT 'admin@agritech.tn', 'Bienvenue sur le forum AgriTech ! Posez vos questions et partagez votre expérience, dans le respect de chacun.', 20
  UNION ALL SELECT 'sami@agritech.tn',  'Je partage mon résultat : avec le goutte-à-goutte, j''ai réduit ma consommation d''eau d''environ 30 % cette saison.', 4
  UNION ALL SELECT 'leila@agritech.tn', 'Quelqu''un a-t-il déjà utilisé un drone pour surveiller des fraises sous tunnel ?', 2
  UNION ALL SELECT 'nadia@agritech.tn', 'Comment entretenir un épandeur d''engrais avant l''hiver ?', 35
) AS d
JOIN User u ON u.email = d.email
ORDER BY d.jours DESC;

INSERT INTO Commentaire (id_user, id_publication, contenu, date_com)
SELECT u.id_user, p.id_publication, d.contenu, NOW() - INTERVAL d.heures HOUR
FROM (
  SELECT 'leila@agritech.tn' AS email, 'Mes tomates cerises%' AS debut, 'Oui, cela ressemble au mildiou. Retirez les feuilles touchées et évitez de mouiller le feuillage.' AS contenu, 200 AS heures
  UNION ALL SELECT 'admin@agritech.tn', 'Mes tomates cerises%',        'Aérez bien la serre et espacez les arrosages.', 190
  UNION ALL SELECT 'sami@agritech.tn',  'Mes tomates cerises%',        'Merci à vous deux, je traite cette semaine.', 180
  UNION ALL SELECT 'sami@agritech.tn',  'Quel est le meilleur moment%', 'Chez moi, à la mi-novembre, quand la moitié des olives change de couleur.', 150
  UNION ALL SELECT 'leila@agritech.tn', 'Bienvenue sur le forum%',     'Merci, très bonne idée !', 450
  UNION ALL SELECT 'leila@agritech.tn', 'Je partage mon résultat%',    'Bravo ! Quelle surface avez-vous équipée ?', 80
  UNION ALL SELECT 'sami@agritech.tn',  'Je partage mon résultat%',    'Un hectare pour commencer.', 75
) AS d
JOIN User u ON u.email = d.email
JOIN Publication p ON p.contenu LIKE d.debut
ORDER BY d.heures DESC;

-- ---------------------------------------------------------------
-- Module Drones : liens avec Plantes, capacités des drones de démonstration
-- (valeurs d'exemple, pas des fiches techniques)
-- ---------------------------------------------------------------
ALTER TABLE MissionDrone
  ADD CONSTRAINT fk_mission_plante FOREIGN KEY (id_plante) REFERENCES Plante (id_plante) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT fk_mission_traitement FOREIGN KEY (id_traitement) REFERENCES Traitement (id_traitement) ON DELETE SET NULL ON UPDATE CASCADE;

UPDATE Drone SET types_mission = 'Surveillance,Cartographie', surface_max_ha = 60 WHERE nom_drone IN ('AgriScan 1', 'AgriScan 3');
UPDATE Drone SET types_mission = 'Surveillance,Cartographie', surface_max_ha = 200 WHERE nom_drone = 'AgriScan 4';
UPDATE Drone SET types_mission = 'Pulvérisation', surface_max_ha = 30 WHERE nom_drone = 'AgriScan 2';
UPDATE Drone SET types_mission = 'Pulvérisation', surface_max_ha = 10 WHERE nom_drone = 'AgriScan 5';
UPDATE Drone SET type_usage = 'Pulvérisation' WHERE nom_drone IN ('AgriScan 2', 'AgriScan 5');
UPDATE Drone SET type_usage = 'Cartographie' WHERE nom_drone = 'AgriScan 4';

UPDATE MissionDrone m JOIN Drone d ON d.id_drone = m.id_drone SET m.type_mission = 'Pulvérisation' WHERE d.nom_drone = 'AgriScan 2';
UPDATE MissionDrone SET code_qr = LEFT(SHA2(CONCAT(RAND(), UUID(), id_mission), 256), 16);
UPDATE MissionDrone m SET m.id_plante = (SELECT MIN(p.id_plante) FROM Plante p WHERE p.id_user = m.id_user) WHERE m.type_mission = 'Surveillance';
