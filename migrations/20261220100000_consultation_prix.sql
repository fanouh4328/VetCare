-- Prix de la consultation (utilisé pour la facturation)
ALTER TABLE consultations ADD COLUMN prix REAL NOT NULL DEFAULT 0;