-- AgriTech — migration pour une base DEJA installee (ne supprime aucune donnee)
-- Solde en points (1 point = 1 TND) : recharge par Stripe, paiement des achats et des réservations.
-- Les commandes déjà passées restent « non_paye » : elles ne débitent et ne remboursent rien.
-- À importer une seule fois, après migration_qr_contrats.sql :
--   C:\xampp\mysql\bin\mysql -u root -e "source migration_solde.sql"   ou phpMyAdmin > Importer
USE agritech;
SET NAMES utf8mb4;

ALTER TABLE User
  ADD COLUMN solde DECIMAL(12,2) NOT NULL DEFAULT 0 COMMENT 'balance in points (1 point = 1 TND), always the sum of MouvementSolde' AFTER archive;

ALTER TABLE CommandeMateriel
  ADD COLUMN paiement ENUM('non_paye','bloque','paye','rembourse') NOT NULL DEFAULT 'non_paye' COMMENT 'points of the buyer: bloque = held, paye = given to the seller, rembourse = given back; non_paye = order older than the balance' AFTER statut,
  ADD COLUMN commission DECIMAL(10,2) NOT NULL DEFAULT 0 COMMENT 'points kept by AgriTech when the seller is paid' AFTER paiement;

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
