-- Statut du rendez-vous / consultation
ALTER TABLE consultations ADD COLUMN statut TEXT NOT NULL DEFAULT 'planifie';