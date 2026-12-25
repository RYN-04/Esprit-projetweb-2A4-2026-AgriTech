-- AgriTech — migration pour une base DEJA installee (ne supprime aucune donnee)
-- QR codes du matériel et des contrats : un code secret aléatoire par matériel et par commande.
-- Archivage d'une annonce ou d'un compte qui a des contrats (il ne peut plus être supprimé).
-- Les codes sont créés automatiquement à la première utilisation (NULL en attendant).
-- À importer une seule fois, après migration_reservations.sql :
--   C:\xampp\mysql\bin\mysql -u root -e "source migration_qr_contrats.sql"   ou phpMyAdmin > Importer
USE agritech;
SET NAMES utf8mb4;

ALTER TABLE Materiel
  ADD COLUMN code_qr CHAR(16) CHARACTER SET ascii COLLATE ascii_bin NULL COMMENT 'random secret code of the QR code, created on first use' AFTER seuil_alerte,
  ADD COLUMN archive TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 = archived: hidden from the shop, contracts still valid' AFTER code_qr,
  ADD UNIQUE KEY uq_materiel_code_qr (code_qr);

ALTER TABLE User
  ADD COLUMN archive TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 = archived by the admin: hidden from the users list, always inactif' AFTER face_descriptor;

ALTER TABLE CommandeMateriel
  ADD COLUMN code_qr CHAR(16) CHARACTER SET ascii COLLATE ascii_bin NULL COMMENT 'random secret code of the contract QR code, created on first use' AFTER statut,
  ADD UNIQUE KEY uq_commande_code_qr (code_qr);
