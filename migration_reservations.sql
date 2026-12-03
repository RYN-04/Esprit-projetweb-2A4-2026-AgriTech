-- AgriTech — migration pour une base DEJA installee (ne supprime aucune donnee)
-- Boutique de matériel : cycle de vie d'une réservation. Le vendeur accepte (confirmee) ou refuse (refusee),
-- puis marque le matériel comme rendu (terminee). Les réservations déjà « en_cours » restent valides
-- (« en attente » de la réponse du vendeur). À importer une seule fois, après migration_boutique.sql :
--   C:\xampp\mysql\bin\mysql -u root -e "source migration_reservations.sql"   ou phpMyAdmin > Importer
USE agritech;
SET NAMES utf8mb4;

ALTER TABLE CommandeMateriel
  MODIFY statut ENUM('confirmee','en_cours','annulee','refusee','terminee') NOT NULL
  COMMENT 'achat = confirmee; reservation = en_cours (waiting for the seller) -> confirmee (accepted) -> terminee (returned), or refusee / annulee';

ALTER TABLE NotificationMateriel
  MODIFY type ENUM('commande','stock_bas','rupture','annulation','confirmation','refus','retour') NOT NULL;
