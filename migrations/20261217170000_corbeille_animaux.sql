-- VetCare V1
-- Corbeille des animaux (suppression logique)
-- Base de données : SQLite

ALTER TABLE animaux ADD COLUMN deleted_at TEXT;
