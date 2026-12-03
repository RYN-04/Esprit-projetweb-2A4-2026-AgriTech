-- AgriTech — migration pour une base DEJA installee (ne supprime aucune donnee)
-- Module Energie : notifications (admin + agriculteur) -> nouveau type « energie ».
-- A importer une seule fois dans phpMyAdmin (base agritech).
USE agritech;

ALTER TABLE NotificationMateriel
  MODIFY type ENUM('commande','stock_bas','rupture','annulation','confirmation','refus','retour','energie') NOT NULL;
