-- AgriTech database schema (diagram: docs/diagram.md)
-- Import: phpMyAdmin > Import > schema.sql, or: mysql -u root < schema.sql
-- This file already contains every migration (migration_energie.sql, migration_face_id.sql,
-- migration_photo_demande.sql, migration_materiel.sql, migration_boutique.sql, migration_reservations.sql,
-- migration_qr_contrats.sql, migration_solde.sql). Those files are only for a database
-- installed before the change: a fresh install only needs schema.sql + seed.sql.

CREATE DATABASE IF NOT EXISTS agritech
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE agritech;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS MouvementSolde, RechargeStripe, Traitement, Plante, Commentaire, Publication,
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
  PRIMARY KEY (id_drone)
) ENGINE=InnoDB;

CREATE TABLE MissionDrone (
  id_mission   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_user      INT UNSIGNED NOT NULL,
  id_drone     INT UNSIGNED NOT NULL,
  date_mission DATE         NOT NULL,
  zone         VARCHAR(150) NOT NULL,
  statut       VARCHAR(50)  NOT NULL,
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
