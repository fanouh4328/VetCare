-- VetCare V1
-- Mode de paiement des factures et des paiements
-- Base de données : SQLite

ALTER TABLE factures ADD COLUMN mode_paiement TEXT NOT NULL DEFAULT 'especes';
ALTER TABLE paiements ADD COLUMN mode_paiement TEXT NOT NULL DEFAULT 'especes';
