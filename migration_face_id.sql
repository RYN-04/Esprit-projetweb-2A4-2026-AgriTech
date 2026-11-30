-- AgriTech — migration Face ID pour une base DEJA installee (ne supprime aucune donnee)
-- A importer une seule fois dans phpMyAdmin (base agritech).
USE agritech;

ALTER TABLE User
  ADD COLUMN face_descriptor TEXT NULL COMMENT 'Face ID: JSON array of 128 numbers computed in the browser (no image stored), NULL = not enrolled';
